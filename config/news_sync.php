<?php

return [
    'timeout_seconds' => 15,
    'article_timeout_seconds' => 12,
    'image_timeout_seconds' => 10,
    'og_timeout_seconds' => 6,
    'max_per_feed' => 8,
    'max_total' => 28,
    'max_paragraphs' => 10,
    'fetch_full_article' => true,
    'fetch_og_image' => true,

    'feeds' => [
        [
            'id' => 'antara_sumbar',
            'name' => 'Antara News Sumbar',
            'url' => 'https://sumbar.antaranews.com/rss/terkini.xml',
            'default_location' => 'Sumatera Barat',
            'is_google_news' => false,
        ],
        [
            'id' => 'sindonews_daerah',
            'name' => 'SINDOnews Daerah',
            'url' => 'https://daerah.sindonews.com/rss',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'detik_news',
            'name' => 'detikNews',
            'url' => 'https://news.detik.com/berita/rss',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'cnn_nasional',
            'name' => 'CNN Indonesia',
            'url' => 'https://www.cnnindonesia.com/nasional/rss',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'okezone_news',
            'name' => 'Okezone News',
            'url' => 'https://sindikasi.okezone.com/index.php/rss/1/RSS2.0',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'antara_top',
            'name' => 'Antara News',
            'url' => 'https://www.antaranews.com/rss/top-news.xml',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'antara_terkini',
            'name' => 'Antara News',
            'url' => 'https://www.antaranews.com/rss/terkini.xml',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'tempo_nasional',
            'name' => 'Tempo.co',
            'url' => 'https://rss.tempo.co/nasional',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'republika',
            'name' => 'Republika',
            'url' => 'https://www.republika.co.id/rss',
            'default_location' => 'Indonesia',
            'is_google_news' => false,
        ],
        [
            'id' => 'google_news_longsor',
            'name' => 'Google News Indonesia',
            'url' => 'https://news.google.com/rss/search?q=%22tanah+longsor%22+%22Sumatera+Barat%22+OR+Indonesia+BPBD+OR+BNPB&hl=id&gl=ID&ceid=ID:id',
            'default_location' => 'Indonesia',
            'is_google_news' => true,
        ],
        [
            'id' => 'google_news_sumbar',
            'name' => 'Google News Indonesia',
            'url' => 'https://news.google.com/rss/search?q=banjir+OR+%22tanah+longsor%22+%22Sumatera+Barat%22&hl=id&gl=ID&ceid=ID:id',
            'default_location' => 'Sumatera Barat',
            'is_google_news' => true,
        ],
    ],

    'fallback_images' => [
        'Banjir' => 'images/news-fallback-banjir.jpg',
        'Tanah Longsor' => 'images/news-fallback-longsor.jpg',
        'Kesiapsiagaan' => 'images/figma-dashboard-news.jpeg',
    ],
];
