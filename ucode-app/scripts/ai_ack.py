#!/usr/bin/env python3
"""Generate a short, warm acknowledgment message for a live-chat visitor.
Called by PHP via shell_exec. Prints ONLY the message text to stdout.
Falls back to a friendly static line if the LLM is unavailable."""
import os
import sys
import asyncio


def fallback(name: str) -> str:
    # Return nothing so the PHP caller uses the admin-configured chat message.
    return ""


async def generate(name: str, issue: str, company: str) -> str:
    from emergentintegrations.llm.chat import LlmChat, UserMessage

    key = os.environ.get("EMERGENT_LLM_KEY", "")
    if not key:
        return fallback(name)

    system = (
        f"You are a friendly customer-support assistant for {company}. "
        "A visitor just started a live chat and chose to continue chatting. "
        "Write ONE short, warm acknowledgment (2-3 sentences, no lists). "
        "Thank them for contacting support, reassure them a human agent will "
        "connect within a few moments, and invite them to share more details "
        "meanwhile. Be natural and empathetic. Do not use markdown or emojis "
        "beyond at most one. Address them by first name if provided."
    )
    ctx = f"Visitor name: {name or 'unknown'}."
    if issue:
        ctx += f" Issue they described: {issue}"

    chat = LlmChat(
        api_key=key,
        session_id=f"chat-ack-{abs(hash(name + issue)) % 100000}",
        system_message=system,
    ).with_model("anthropic", "claude-sonnet-4-6")

    resp = await asyncio.wait_for(chat.send_message(UserMessage(text=ctx)), timeout=9)
    text = (resp or "").strip()
    low = text.lower()
    bad = ("context deadline", "deadline exceeded", "internal server error",
           "bad gateway", "service unavailable", "rate limit", "timeout")
    if not text or len(text) < 20 or any(b in low for b in bad):
        return fallback(name)
    return text


def main() -> None:
    name = sys.argv[1].strip() if len(sys.argv) > 1 else ""
    issue = sys.argv[2].strip() if len(sys.argv) > 2 else ""
    company = sys.argv[3].strip() if len(sys.argv) > 3 else "our team"
    try:
        msg = asyncio.run(generate(name, issue, company))
    except Exception:
        msg = fallback(name)
    sys.stdout.write(msg)


if __name__ == "__main__":
    main()
