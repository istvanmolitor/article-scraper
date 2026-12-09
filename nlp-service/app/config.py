from pydantic_settings import BaseSettings


class Settings(BaseSettings):
    hungarian_model: str = "hu_core_news_lg"
    pipeline_version: str = "1.0"
    keyword_limit: int = 30
    face_model_config_path: str = "models/deploy.prototxt"
    face_model_weights_path: str = "models/res10_300x300_ssd_iter_140000_fp16.caffemodel"
    face_confidence_threshold: float = 0.6


settings = Settings()
