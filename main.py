
import os
import asyncio
from pathlib import Path

from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles
from fastapi.responses import FileResponse
from pydantic import BaseModel
from dotenv import load_dotenv

from google import genai
from google.genai import types
from mcp import Client, StdioServerParameters


# Load environment variables
BASE_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = BASE_DIR.parent

load_dotenv(BASE_DIR / ".env")

GEMINI_API_KEY = os.getenv("GEMINI_API_KEY")

if not GEMINI_API_KEY:
    raise ValueError("GEMINI_API_KEY not found!")


# Gemini Configuration
gemini = genai.Client(api_key=GEMINI_API_KEY)

MODEL = "gemini-3.5-flash-lite"


# MCP Server Configuration
server_params = StdioServerParameters(
    command=r"C:\xampp0\php\php.exe",
    args=[str(PROJECT_ROOT / "mcp" / "server.php")],
    cwd=str(PROJECT_ROOT),
    encoding="utf-8"
)


# FastAPI Application
app = FastAPI(
    title="Personal Notes AI Assistant",
    version="1.0.0"
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"]
)


# Chat Request Model
class ChatRequest(BaseModel):
    message: str


@app.get("/")
def home():
    return FileResponse(BASE_DIR / "static" / "index.html")



# Health Route
@app.get("/health")
def health():
    return {
        "status": "OK",
        "gemini_api_key_configured": bool(GEMINI_API_KEY)
    }


# Format MCP Result
def format_tool_result(result):
    output = []

    for item in result.content:
        if hasattr(item, "text"):
            output.append(item.text)

    return "\n".join(output)


# AI Chat Function
async def chat_with_mcp(question):

    async with Client(server_params) as mcp_client:

        tools_result = await mcp_client.list_tools()

        function_declarations = []

        for tool in tools_result.tools:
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
                        "Use MCP tools to answer questions about notes "
                        "and categories. Never invent note information. "
                        "Respect the authenticated user's data."
                    )
                )
            )

            function_calls = response.function_calls

            if not function_calls:
                return response.text or "No response generated."

            contents.append(response.candidates[0].content)

            for function_call in function_calls:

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

        return "Maximum tool calls reached."


# Chat API
@app.post("/chat")
async def chat(request: ChatRequest):

    if not request.message.strip():
        raise HTTPException(
            status_code=400,
            detail="Message cannot be empty."
        )

    try:
        answer = await chat_with_mcp(request.message)

        return {
            "reply": answer
        }

    except Exception as error:
        raise HTTPException(
            status_code=500,
            detail=str(error)
        )
