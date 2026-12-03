import json
import os
import sys
import wave

from piper import PiperVoice


def main():
    if len(sys.argv) != 2:
        raise ValueError("Expected the Nepali voice model path.")

    request = json.loads(sys.stdin.buffer.read())
    text = request.get("text") if isinstance(request, dict) else None
    if not isinstance(text, str) or not text.strip() or len(text) > 1800:
        raise ValueError("Invalid text for local speech synthesis.")

    if os.name == "nt":
        import msvcrt

        msvcrt.setmode(sys.stdout.fileno(), os.O_BINARY)

    voice = PiperVoice.load(sys.argv[1])
    with wave.open(sys.stdout.buffer, "wb") as wav_file:
        voice.synthesize_wav(text, wav_file)


if __name__ == "__main__":
    main()
