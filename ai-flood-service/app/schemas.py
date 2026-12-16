from pydantic import BaseModel, Field


class InferenceResponse(BaseModel):
    status: str
    water_level_cm: float | None = None
    confidence: float | None = None
    latency_ms: float
    detections: list[dict] = Field(default_factory=list)
    laravel: dict
