import asyncio
import re
import sys
import edge_tts


def split_chunks(text: str, max_len: int = 360) -> list[str]:
    sentences = [s.strip() for s in re.split(r'(?<=[.!?])\s+', text.strip()) if s.strip()]
    chunks: list[str] = []
    current = ""
    for sentence in sentences:
        if len(current) + len(sentence) + 1 > max_len and current:
            chunks.append(current.strip())
            current = sentence
        else:
            current = f"{current} {sentence}".strip()
    if current:
        chunks.append(current)
    return chunks or [text.strip()]


async def synth_chunk(sem: asyncio.Semaphore, text: str, voice: str) -> bytes:
    async with sem:
        buf = bytearray()
        communicate = edge_tts.Communicate(text, voice)
        async for chunk in communicate.stream():
            if chunk["type"] == "audio":
                buf.extend(chunk["data"])
        return bytes(buf)


async def main() -> None:
    if len(sys.argv) != 4:
        sys.exit(2)
    voice, input_path, output_path = sys.argv[1], sys.argv[2], sys.argv[3]
    with open(input_path, "r", encoding="utf-8") as fh:
        text = fh.read().strip()
    chunks = split_chunks(text)
    sem = asyncio.Semaphore(4)
    audio_parts = await asyncio.gather(*(synth_chunk(sem, c, voice) for c in chunks))
    with open(output_path, "wb") as out:
        for part in audio_parts:
            out.write(part)


if __name__ == "__main__":
    asyncio.run(main())
