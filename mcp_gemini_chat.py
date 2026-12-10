
import asyncio
import json
import os
from pathlib import Path

from dotenv import load_dotenv
from google import genai
from google.genai import types
from mcp import Client, StdioServerParameters


# Load API Key
BASE_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = BASE_DIR.parent

load_dotenv(BASE_DIR / ".env")

API_KEY = os.getenv("GEMINI_API_KEY")

if not API_KEY:
    raise ValueError("GEMINI_API_KEY not found!")

# Gemini Client
gemini = genai.Client(api_key=API_KEY)

MODEL = "gemini-3.5-flash-lite"


# PHP MCP Server Configuration
server_params = StdioServerParameters(
    command=r"C:\xampp0\php\php.exe",
    args=[str(PROJECT_ROOT / "mcp" / "server.php")],
    cwd=str(PROJECT_ROOT),
    encoding="utf-8"
)


def format_tool_result(result):

    output = []

    for item in result.content:
        if hasattr(item, "text"):
            output.append(item.text)

    return "\n".join(output)


async def chat_with_mcp(question, mcp_client, gemini_tools):

    contents = [
        types.Content(
            role="user",
            parts=[types.Part.from_text(text=question)]
        )
    ]

    for attempt in range(5):

        response = gemini.models.generate_content(
            model=MODEL,
            contents=contents,
            config=types.GenerateContentConfig(
                tools=[gemini_tools],
                system_instruction=(
                    "You are a helpful Personal Notes Assistant. "
                    "Use the available MCP tools to answer questions "
                    "about the user's personal notes and categories. "
                    "Never invent note information. "
                    "Respect the authenticated user's data."
                )
            )
        )

        function_calls = response.function_calls

        if not function_calls:
            return response.text or "I could not generate a response."

        contents.append(response.candidates[0].content)

        for function_call in function_calls:

            print(f"\nUsing MCP Tool: {function_call.name}")

            result = await mcp_client.call_tool(
                function_call.name,
                dict(function_call.args or {})
            )

            tool_result = format_tool_result(result)

            contents.append(
                types.Content(
                    role="user",
                    parts=[
                        types.Part.from_function_response(
                            name=function_call.name,
                            response={"result": tool_result}
                        )
                    ]
                )
            )

    return "Maximum tool calls reached. Please try again."


async def main():

    print("=" * 45)
    print(" PERSONAL NOTES AI ASSISTANT")
    print(" Gemini + PHP MCP Server")
    print("=" * 45)

    async with Client(server_params) as mcp_client:

        print("\nConnected to PHP MCP Server!")

        tools_result = await mcp_client.list_tools()

        mcp_tools = tools_result.tools

        function_declarations = []

        for tool in mcp_tools:

            function_declarations.append(
                types.FunctionDeclaration(
                    name=tool.name,
                    description=tool.description or tool.name,
                    parameters=tool.input_schema
                )
            )

        gemini_tools = types.Tool(
            function_declarations=function_declarations
        )

        print("\nAvailable MCP Tools:")

        for tool in mcp_tools:
            print("-", tool.name)

        print("\nGemini + MCP integration is ready!")
        print("Type 'exit' to stop.\n")

        while True:

            question = input("You: ").strip()

            if question.lower() == "exit":
                print("Goodbye!")
                break

            if not question:
                continue

            try:

                answer = await chat_with_mcp(
                    question,
                    mcp_client,
                    gemini_tools
                )

                print("\nAI:", answer, "\n")

            except Exception as error:

                print("\nError:", type(error).__name__)
                print("Details:", str(error))


if __name__ == "__main__":
    asyncio.run(main())
