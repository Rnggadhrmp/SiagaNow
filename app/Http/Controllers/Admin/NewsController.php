<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Services\AdminAuditLogger;
use App\Services\AdminNewsMutation;
use App\Services\OfficialNewsCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $articles = NewsArticle::query()
            ->when($request->filled('status'), fn ($q) => $q->where('publication_status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.news.index', compact('articles'));
    }

    public function create(): View
    {
        return view('admin.news.form', ['article' => new NewsArticle]);
    }

    public function store(Request $request, AdminAuditLogger $audit, AdminNewsMutation $news): RedirectResponse
    {
        $data = $this->validated($request);
        $data['author_user_id'] = $request->user()->id;
        $data['is_simulation'] = $request->boolean('is_simulation');
        unset($data['image']);
        $this->assertPublishSource($data);
        $article = new NewsArticle;

        $news->commit($article, $request->file('image'), function (?string $imagePath) use ($article, $request, $audit, $data): ?string {
            $data['slug'] = $this->uniqueSlug($data['title']);
            $data['image_path'] = $imagePath;
            $data['published_at'] = $data['publication_status'] === 'published' ? now() : null;
            if (! $article->fill($data)->save()) {
                throw new RuntimeException('Article was not created.');
            }
            $audit->record($request, 'news.created', 'Artikel dibuat.', $article,
                ['publication_status' => $article->publication_status], requirePersisted: true);

            return null;
        });

        return redirect()->route('admin.news.edit', $article)->with('success', 'Artikel berhasil disimpan.');
    }

    public function edit(NewsArticle $article): View
    {
        return view('admin.news.form', compact('article'));
    }

    public function update(Request $request, NewsArticle $article, AdminAuditLogger $audit, AdminNewsMutation $news): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_simulation'] = $request->boolean('is_simulation');
        unset($data['image']);
        $this->assertPublishSource($data);

        $news->commit($article, $request->file('image'), function (?string $replacement) use ($article, $request, $audit, $data): ?string {
            $current = $this->lockArticle($request, $article);
            $previous = $current->image_path;
            if ($current->is_simulation && ! $data['is_simulation']) {
                throw ValidationException::withMessages(['is_simulation' => 'Artikel simulasi tidak dapat diubah menjadi berita aktual.']);
            }
            $official = $current->officialSource();
            if ($official !== null && ($data['is_simulation']
                || ($data['source_name'] ?? null) !== $official['source_name']
                || ($data['source_url'] ?? null) !== $official['url'])) {
                throw ValidationException::withMessages(['source_url' => 'Sumber artikel kurasi resmi tidak dapat diubah.']);
            }
            if ($official === null && $data['title'] !== $current->title) {
                $data['slug'] = $this->uniqueSlug($data['title'], $current->id);
            }
            if ($replacement !== null) {
                $data['image_path'] = $replacement;
            }
            $data['published_at'] = $data['publication_status'] === 'published' ? ($current->published_at ?? now()) : null;
            if (! $current->update($data)) {
                throw new RuntimeException('Article was not updated.');
            }
            $audit->record($request, 'news.updated', 'Artikel diperbarui.', $current,
                ['changed_fields' => array_keys($data)], requirePersisted: true);

            return $replacement === null ? null : $previous;
        });

        return back()->with('success', 'Artikel berhasil diperbarui.');
    }

    public function updatePublication(Request $request, NewsArticle $article, AdminAuditLogger $audit, AdminNewsMutation $news): RedirectResponse
    {
        $data = $request->validate(['publication_status' => ['required', Rule::in(['draft', 'published', 'archived'])]]);
        $news->commit($article, null, function () use ($article, $request, $audit, $data): ?string {
            $current = $this->lockArticle($request, $article);
            $this->assertPublishSource(array_replace($current->toArray(), $data));
            $previous = $current->publication_status;
            if (! $current->update([
                'publication_status' => $data['publication_status'],
                'published_at' => $data['publication_status'] === 'published' ? ($current->published_at ?? now()) : null,
            ])) {
                throw new RuntimeException('Article publication was not updated.');
            }
            $audit->record($request, 'news.publication_changed', 'Status publikasi artikel diubah.', $current,
                ['from' => $previous, 'to' => $current->publication_status], requirePersisted: true);

            return null;
        });

        return back()->with('success', 'Status publikasi diperbarui.');
    }

    public function destroy(NewsArticle $article, Request $request, AdminAuditLogger $audit, AdminNewsMutation $news): RedirectResponse
    {
        $news->commit($article, null, function () use ($article, $request, $audit): ?string {
            $current = $this->lockArticle($request, $article);
            $path = $current->image_path;
            if (! $current->delete()) {
                throw new RuntimeException('Article was not deleted.');
            }
            $audit->record($request, 'news.deleted', 'Artikel dihapus.', $current,
                ['title' => $current->title], requirePersisted: true);

            return $path;
        });

        return redirect()->route('admin.news.index')->with('success', 'Artikel berhasil dihapus.');
    }

    private function lockArticle(Request $request, NewsArticle $article): NewsArticle
    {
        abort_unless($request->user()->fresh()?->hasAdminPermission('news.manage'), 403);

        return $article->newQuery()->useWritePdo()->lockForUpdate()->findOrFail($article->getKey());
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'summary' => ['required', 'string', 'max:2000'],
            'body' => ['required', 'string', 'max:50000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
            'publication_status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'is_simulation' => ['nullable', 'boolean'],
        ]);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
        if (str_starts_with($base, 'kurasi-')) {
            $base = 'artikel-'.$base;
        }
        $slug = $base;
        $suffix = 2;
        while (NewsArticle::query()->useWritePdo()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }
        return $slug;
    }

    private function assertPublishSource(array $data): void
    {
        if (($data['publication_status'] ?? null) !== 'published' || ! empty($data['is_simulation'])) {
            return;
        }

        $name = $data['source_name'] ?? '';
        $url = OfficialNewsCatalog::safeLink($data['source_url'] ?? null);
        if (blank($name) || $url === null) {
            throw ValidationException::withMessages([
                'source_url' => 'Cantumkan sumber yang dapat diperiksa sebelum menerbitkan berita aktual, atau tandai dengan jelas sebagai simulasi.',
            ]);
        }
        if (! app(OfficialNewsCatalog::class)->matchesClaimedPublisher($name, $url)) {
            throw ValidationException::withMessages([
                'source_url' => 'Tautan artikel harus berasal dari situs HTTPS instansi yang dicantumkan.',
            ]);
        }
    }
}
