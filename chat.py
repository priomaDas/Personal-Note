
from pathlib import Path
from dotenv import load_dotenv
from google import genai
import os

# Load environment variables
BASE_DIR = Path(__file__).resolve().parent
load_dotenv(BASE_DIR / ".env")

API_KEY = os.getenv("GEMINI_API_KEY")

if not API_KEY:
    print("GEMINI_API_KEY not found!")
    raise SystemExit(1)

# Gemini Client
client = genai.Client(api_key=API_KEY)

MODEL = "gemini-3.5-flash-lite"


def ask_gemini(question):
    response = client.models.generate_content(
        model=MODEL,
        contents=question
    )

    return response.text


if __name__ == "__main__":

    print("Personal Notes AI Assistant")
    print("Type 'exit' to stop.\n")

    while True:

        question = input("You: ")

        if question.lower() == "exit":
            print("Goodbye!")
            break

        try:
            answer = ask_gemini(question)
            print("\nAI:", answer, "\n")

        except Exception as error:
            print("Error:", type(error).__name__)
            print("Details:", str(error))
