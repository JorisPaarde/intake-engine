#!/usr/bin/env python3
"""Extract hand-verifiable snippets from nuaircolatenplaatsen.nl HTML fixtures."""

from __future__ import annotations

import json
import re
from html import unescape
from pathlib import Path

ROOT = Path(__file__).resolve().parent
MANIFEST_PATH = ROOT / "manifest.json"
OUTPUT_PATH = ROOT / "hand-reference.json"

EMAIL_RE = re.compile(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}")
TEL_HREF_RE = re.compile(r'href=["\']tel:([^"\']+)["\']', re.I)
MAILTO_HREF_RE = re.compile(r'href=["\']mailto:([^"\']+)["\']', re.I)
LOGO_IMG_RE = re.compile(
    r'<img[^>]+src=["\']([^"\']*logo[^"\']*)["\'][^>]*(?:alt=["\']([^"\']*)["\'])?',
    re.I,
)
LINK_ICON_RE = re.compile(
    r'<link[^>]+rel=["\'](?:icon|apple-touch-icon)["\'][^>]+href=["\']([^"\']+)["\']',
    re.I,
)
CSS_LOGO_URL_RE = re.compile(
    r'background-image:\s*url\(["\']?([^"\')\s]*logo[^"\')\s]*)["\']?\)',
    re.I,
)
P_WITH_GARANTIE_RE = re.compile(r"<p[^>]*>([^<]*garantie[^<]*)</p>", re.I)
ICON_LIST_TEXT_RE = re.compile(
    r'<span class="elementor-icon-list-text">([^<]+)</span>',
    re.I,
)
GARANTIE_SNIPPET_RE = re.compile(r".{0,120}garantie.{0,120}", re.I | re.DOTALL)
PRODUCT_TITLE_RE = re.compile(r"<title>([^<]+)</title>", re.I)
PRODUCT_SLUG_RE = re.compile(r"/product/([a-z0-9-]+)/", re.I)


def strip_tags(html: str) -> str:
    text = re.sub(r"<[^>]+>", " ", html)
    text = unescape(text)
    return re.sub(r"\s+", " ", text).strip()


def unique_sorted(items: list[str]) -> list[str]:
    seen: set[str] = set()
    out: list[str] = []
    for item in items:
        key = item.strip()
        if not key or key in seen:
            continue
        seen.add(key)
        out.append(key)
    return sorted(out, key=str.casefold)


def load_manifest_urls() -> dict[str, str]:
    if not MANIFEST_PATH.is_file():
        return {}
    data = json.loads(MANIFEST_PATH.read_text(encoding="utf-8"))
    return {entry["file"]: entry["source_url"] for entry in data.get("files", [])}


def extract_from_html(filename: str, html: str, source_url: str) -> dict:
    phones = [unescape(m.group(1)).strip() for m in TEL_HREF_RE.finditer(html)]
    emails = [unescape(m.group(1)).split("?")[0].strip() for m in MAILTO_HREF_RE.finditer(html)]
    emails += EMAIL_RE.findall(html)

    logo_urls: list[str] = []
    logo_alts: list[str] = []
    for m in LOGO_IMG_RE.finditer(html):
        logo_urls.append(unescape(m.group(1)).strip())
        if m.group(2):
            logo_alts.append(unescape(m.group(2)).strip())
    for m in LINK_ICON_RE.finditer(html):
        logo_urls.append(unescape(m.group(1)).strip())
    for m in CSS_LOGO_URL_RE.finditer(html):
        logo_urls.append(unescape(m.group(1)).strip())

    icon_list_texts = [unescape(m.group(1)).strip() for m in ICON_LIST_TEXT_RE.finditer(html)]

    guarantee_snippets: list[str] = []
    for m in P_WITH_GARANTIE_RE.finditer(html):
        snippet = strip_tags(m.group(1))
        if snippet:
            guarantee_snippets.append(snippet)
    if not guarantee_snippets:
        for m in GARANTIE_SNIPPET_RE.finditer(html):
            snippet = strip_tags(m.group(0))
            if snippet and len(snippet) >= 8 and "garantie" in snippet.casefold():
                guarantee_snippets.append(snippet)

    brands: list[str] = []
    if filename.startswith("product-"):
        slug_match = PRODUCT_SLUG_RE.search(source_url)
        if slug_match:
            brands.append(slug_match.group(1).replace("-airco", "").replace("-", " "))
        title = PRODUCT_TITLE_RE.search(html)
        if title:
            brands.append(strip_tags(title.group(1)))

    return {
        "phones": unique_sorted(phones),
        "emails": unique_sorted(emails),
        "icon_list_texts": unique_sorted(icon_list_texts),
        "logo_urls": unique_sorted(logo_urls),
        "logo_alts": unique_sorted(logo_alts),
        "guarantee_snippets": unique_sorted(guarantee_snippets)[:25],
        "brands": unique_sorted(brands),
    }


def guess_work_area_cities(icon_texts: list[str]) -> list[str]:
    """Cities/regions from footer service-area list (short plain labels only)."""
    skip_prefixes = ("adres:", "postcode:", "plaats:", "email:", "kvk:")
    cities: list[str] = []
    for text in icon_texts:
        lower = text.casefold()
        if any(lower.startswith(p) for p in skip_prefixes):
            continue
        if "@" in text or re.search(r"\d{3,}", text):
            continue
        if len(text) > 40:
            continue
        cities.append(text)
    return unique_sorted(cities)


def main() -> None:
    manifest_urls = load_manifest_urls()
    per_file: dict[str, dict] = {}
    aggregate = {
        "phones": [],
        "emails": [],
        "work_area_cities": [],
        "brands": [],
        "logo_urls": [],
        "guarantee_snippets": [],
    }

    for path in sorted(ROOT.iterdir()):
        if path.suffix.lower() not in {".html"}:
            continue
        html = path.read_text(encoding="utf-8", errors="replace")
        source_url = manifest_urls.get(path.name, "")
        extracted = extract_from_html(path.name, html, source_url)
        per_file[path.name] = {"source_url": source_url, **extracted}

        aggregate["phones"].extend(extracted["phones"])
        aggregate["emails"].extend(extracted["emails"])
        aggregate["brands"].extend(extracted["brands"])
        aggregate["logo_urls"].extend(extracted["logo_urls"])
        aggregate["guarantee_snippets"].extend(extracted["guarantee_snippets"])
        aggregate["work_area_cities"].extend(guess_work_area_cities(extracted["icon_list_texts"]))

    # Prefer home.html footer cities when present
    home_icons = per_file.get("home.html", {}).get("icon_list_texts", [])
    work_from_home = guess_work_area_cities(home_icons)
    if work_from_home:
        aggregate["work_area_cities"] = work_from_home

    output = {
        "site": "nuaircolatenplaatsen.nl",
        "extracted_from": sorted(per_file.keys()),
        "aggregate": {
            "phones": unique_sorted(aggregate["phones"]),
            "emails": unique_sorted(aggregate["emails"]),
            "work_area_cities": unique_sorted(aggregate["work_area_cities"]),
            "brands": unique_sorted(aggregate["brands"]),
            "logo_urls": unique_sorted(aggregate["logo_urls"]),
            "company_logo_url": next(
                (
                    u
                    for u in unique_sorted(aggregate["logo_urls"])
                    if "logo-geen-achtergrond" in u.casefold() and "-100x100" not in u
                ),
                None,
            ),
            "guarantee_snippets": unique_sorted(aggregate["guarantee_snippets"])[:30],
        },
        "per_file": per_file,
    }

    OUTPUT_PATH.write_text(json.dumps(output, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"Wrote {OUTPUT_PATH}")


if __name__ == "__main__":
    main()