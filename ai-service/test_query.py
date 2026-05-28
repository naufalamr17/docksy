import asyncio
import traceback
from app.models.schemas import QueryRequest
from app.routers.query import query_stream

async def test_endpoint():
    request = QueryRequest(
        query="hi",
        team_id="test-team",
        model="openrouter",
        top_k=2
    )
    
    try:
        response = await query_stream(request)
        print("Response received:")
        if hasattr(response, 'body_iterator'):
            async for chunk in response.body_iterator:
                print(chunk)
        else:
            print(response)
    except Exception as e:
        print("Exception caught:")
        traceback.print_exc()

if __name__ == "__main__":
    asyncio.run(test_endpoint())
