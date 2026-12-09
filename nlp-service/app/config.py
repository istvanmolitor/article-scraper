from pydantic_settings import BaseSettings


class Settings(BaseSettings):
    hungarian_model: str = "hu_core_news_lg"
    pipeline_version: str = "1.0"
    keyword_limit: int = 30


settings = Settings()
