from lingua import Language, LanguageDetectorBuilder

SUPPORTED_DETECTION_LANGUAGES = [
    Language.HUNGARIAN,
    Language.ENGLISH,
    Language.GERMAN,
    Language.FRENCH,
    Language.ROMANIAN,
    Language.SLOVAK,
    Language.UKRAINIAN,
    Language.RUSSIAN,
]

_detector = LanguageDetectorBuilder.from_languages(*SUPPORTED_DETECTION_LANGUAGES).build()


def detect(text: str) -> tuple[str, float]:
    confidence_values = _detector.compute_language_confidence_values(text)

    if not confidence_values:
        return "unknown", 0.0

    top = confidence_values[0]

    return top.language.iso_code_639_1.name.lower(), top.value
