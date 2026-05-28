"""
Document text extraction service.
Supports PDF (pypdf), DOCX (python-docx), XLSX (pandas), with OCR fallback.
"""
from pypdf import PdfReader
from docx import Document as DocxDocument
import pandas as pd
import io
import os
import re
from typing import Optional
from app.config import get_settings

settings = get_settings()


class ExtractedPage:
    """Represents extracted text from a single page/sheet."""
    def __init__(self, text: str, page_number: int, source_type: str):
        self.text = text
        self.page_number = page_number
        self.source_type = source_type


class TextExtractor:
    """Extract text from various document formats."""

    def extract(self, file_bytes: bytes, filename: str) -> list[ExtractedPage]:
        """Extract text from file based on extension."""
        ext = os.path.splitext(filename)[1].lower()

        if ext == ".pdf":
            return self._extract_pdf(file_bytes)
        elif ext in (".docx", ".doc"):
            return self._extract_docx(file_bytes)
        elif ext in (".xlsx", ".xls"):
            return self._extract_xlsx(file_bytes)
        else:
            raise ValueError(f"Unsupported file type: {ext}")

    def _extract_pdf(self, file_bytes: bytes) -> list[ExtractedPage]:
        """Extract text from PDF."""
        pages = []
        reader = PdfReader(io.BytesIO(file_bytes))

        for page_num in range(len(reader.pages)):
            page = reader.pages[page_num]
            text = self._sanitize_text(page.extract_text())

            if text:
                pages.append(ExtractedPage(
                    text=text,
                    page_number=page_num + 1,
                    source_type="pdf"
                ))

        return pages

    def _extract_docx(self, file_bytes: bytes) -> list[ExtractedPage]:
        """Extract text from DOCX file."""
        doc = DocxDocument(io.BytesIO(file_bytes))
        pages = []
        current_text = []
        page_num = 1

        for paragraph in doc.paragraphs:
            text = self._sanitize_text(paragraph.text)
            if text:
                current_text.append(text)

            # Approximate page breaks (DOCX doesn't have real pages)
            # Group every ~3000 chars as a "page"
            combined = "\n".join(current_text)
            if len(combined) > 3000:
                pages.append(ExtractedPage(
                    text=combined,
                    page_number=page_num,
                    source_type="docx"
                ))
                current_text = []
                page_num += 1

        # Remaining text
        if current_text:
            pages.append(ExtractedPage(
                text="\n".join(current_text),
                page_number=page_num,
                source_type="docx"
            ))

        # Also extract from tables
        for table in doc.tables:
            table_text = []
            for row in table.rows:
                row_data = [cell.text.strip() for cell in row.cells]
                table_text.append(" | ".join(row_data))
            if table_text:
                page_num += 1
                pages.append(ExtractedPage(
                    text=self._sanitize_text("\n".join(table_text)),
                    page_number=page_num,
                    source_type="docx_table"
                ))

        return pages

    def _extract_xlsx(self, file_bytes: bytes) -> list[ExtractedPage]:
        """Extract text from XLSX file, each sheet becomes a page."""
        pages = []
        xlsx = pd.ExcelFile(io.BytesIO(file_bytes))

        for sheet_num, sheet_name in enumerate(xlsx.sheet_names, 1):
            df = pd.read_excel(xlsx, sheet_name=sheet_name)

            if df.empty:
                continue

            # Convert DataFrame to readable text
            lines = [f"Sheet: {sheet_name}"]
            lines.append(" | ".join(str(col) for col in df.columns))
            lines.append("-" * 50)

            for _, row in df.iterrows():
                lines.append(" | ".join(str(val) for val in row.values))

            text = self._sanitize_text("\n".join(lines))
            if not text:
                continue

            pages.append(ExtractedPage(
                text=text,
                page_number=sheet_num,
                source_type="xlsx"
            ))

        return pages

    def _sanitize_text(self, text: Optional[str]) -> str:
        """Remove null bytes and normalize whitespace before chunking/storage."""
        if not text:
            return ""

        text = text.replace("\x00", "")
        text = text.replace("\ufeff", "")
        text = re.sub(r"[\x01-\x08\x0B\x0C\x0E-\x1F\x7F]", "", text)
        text = text.replace("\r\n", "\n").replace("\r", "\n")
        text = re.sub(r"[ \t]+\n", "\n", text)
        text = re.sub(r"\n{3,}", "\n\n", text)
        text = re.sub(r"[ \t]{2,}", " ", text)

        return text.strip()
