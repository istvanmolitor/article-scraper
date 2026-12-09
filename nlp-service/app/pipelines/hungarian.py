from collections import Counter

from spacy.language import Language as SpacyLanguage

from app.config import settings
from app.schemas import Analysis, Entity, Keyword

_KEYWORD_POS = {"NOUN", "PROPN", "VERB", "ADJ"}


def analyze(nlp: SpacyLanguage, text: str) -> Analysis:
    doc = nlp(text)

    entity_counts = Counter((ent.text, ent.label_) for ent in doc.ents)
    entities = [
        Entity(text=entity_text, label=label, count=count)
        for (entity_text, label), count in entity_counts.most_common()
    ]

    keyword_counts = Counter(
        token.lemma_.lower()
        for token in doc
        if token.pos_ in _KEYWORD_POS
        and not token.is_stop
        and token.is_alpha
        and len(token.lemma_) >= 3
    )
    keywords = [
        Keyword(lemma=lemma, count=count)
        for lemma, count in keyword_counts.most_common(settings.keyword_limit)
    ]

    return Analysis(
        entities=entities,
        keywords=keywords,
        model=settings.hungarian_model,
        pipeline_version=settings.pipeline_version,
    )
