<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Models\Like;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

/**
 * This controller are handles:
 * - CRUD for Person
 * - recommended (paginated)
 * - like / dislike
 * - liked list for current user
 *
 * Note: this controllers are protected by sanctum auth.
 */

/**
 * @OA\Info(
 *      version="1.0.0",
 *      title="API Documentation",
 *      description="People related endpoints",
 *      @OA\Contact(
 *          email="contact@example.com"
 *      )
 * )
 * 
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */
class PersonController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/people",
     *     tags={"People"},
     *     summary="Listing all of the people (paginated)",
     *     security={{ "bearerAuth": {} }},
     *   @OA\Parameter(
     *     name="per_page",
     *     in="query",
     *     description="Items per page",
     *     @OA\Schema(type="integer", default=10)
     *   ),
     *   @OA\Response(response=200, description="Paginated list")
     * )
     */
    public function index(Request $request)
    {
        // full listing (paginated)
        $perPage = (int) $request->query('per_page', 10);
        $people = Person::paginate($perPage);
        return response()->json($people);
    }

    /**
     * @OA\Get(
     *     path="/api/people/recommended",
     *     tags={"People"},
     *     summary="List recommended people (paginated)",
     *     security={{ "bearerAuth": {} }},
     *   @OA\Parameter(
     *     name="per_page",
     *     in="query",
     *     description="Items per page",
     *     @OA\Schema(type="integer", default=10)
     *   ),
     *   @OA\Response(response=200, description="Paginated list")
     * )
     */
    public function recommended(Request $request)
    {
        $perPage = (int) $request->query('per_page', 10);

        // RAND() works in SQLite and MySQL; PostgreSQL would need RANDOM()
        $people = Person::orderByDesc('likes_count')
            ->orderByRaw('RANDOM()')
            ->paginate($perPage);

        return response()->json($people);
    }

    /**
     * @OA\Get(
     *      path="/api/people/liked",
     *      tags={"People"},
     *      summary="List people liked by current user",
     *      security={{ "bearerAuth": {} }},
     *   @OA\Response(response=200, description="List")
     * )
     */
    public function liked(Request $request)
    {
        $userId = auth()->id();

        $people = Person::whereHas('likes', function ($q) use ($userId) {
            $q->where('user_id', $userId)->where('is_like', true);
        })->get();

        return response()->json($people);
    }

    /**
     * @OA\Post(
     *      path="/api/people/{person}/like",
     *      tags={"People"},
     *      summary="Like a person",
     *      security={{ "bearerAuth": {} }},
     *   @OA\Parameter(name="person", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Liked")
     * )
     */
    public function like(Person $person)
    {
        $user = auth()->user();

        DB::transaction(function () use ($person, $user) {
            $existing = Like::where('person_id', $person->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                if ($existing->is_like) {
                    return; // already liked
                }
                $existing->update(['is_like' => true]);
                $person->increment('likes_count');
                return;
            }

            Like::create([
                'person_id' => $person->id,
                'user_id' => $user->id,
                'is_like' => true,
            ]);

            $person->increment('likes_count');
        });

        return response()->json(['message' => 'liked'], 200);
    }

    /**
     * @OA\Post(
     *      path="/api/people/{person}/dislike",
     *      tags={"People"},
     *      summary="Dislike a person",
     *      security={{ "bearerAuth": {} }},
     *   @OA\Parameter(name="person", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Disliked")
     * )
     */
    public function dislike(Person $person)
    {
        $user = auth()->user();

        DB::transaction(function () use ($person, $user) {
            $existing = Like::where('person_id', $person->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                if (!$existing->is_like) {
                    return; // already disliked
                }
                $existing->update(['is_like' => false]);
                $person->decrement('likes_count');
                return;
            }

            Like::create([
                'person_id' => $person->id,
                'user_id' => $user->id,
                'is_like' => false,
            ]);
        });

        return response()->json(['message' => 'disliked'], 200);
    }

    /**
     * @OA\Post(
     *      path="/api/people",
     *      tags={"People"},
     *      summary="Create person (with pictures)",
     *      security={{ "bearerAuth": {} }},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\MediaType(
     *       mediaType="multipart/form-data",
     *       @OA\Schema(
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="age", type="integer"),
     *         @OA\Property(property="location", type="string"),
     *         @OA\Property(property="pictures[]", type="file", description="Multiple images", collectionFormat="multi")
     *       )
     *     )
     *   ),
     *   @OA\Response(response=201, description="Created")
     * )
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0|max:150',
            'location' => 'nullable|string|max:255',
            'pictures.*' => 'nullable|image|max:5120',
        ]);

        $paths = [];
        if ($request->hasFile('pictures')) {
            foreach ($request->file('pictures') as $file) {
                $paths[] = $file->store('people', 'public');
            }
        }

        $person = Person::create([
            'name' => $data['name'],
            'age' => $data['age'],
            'location' => $data['location'] ?? null,
            'pictures' => $paths,
        ]);

        return response()->json($person, 201);
    }

    /**
     * @OA\Patch(
     *      path="/api/people/{person}",
     *      tags={"People"},
     *      summary="update person (partial)",
     *      security={{ "bearerAuth": {} }},
     *   @OA\Parameter(name="person", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\RequestBody(
     *       required=true,
     *       @OA\JsonContent(
     *           required={"name","age"},
     *           @OA\Property(property="name", type="string", example="Anton"),
     *           @OA\Property(property="age", type="integer", example="25"),
     *           @OA\Property(property="location", type="string", example="bali")
     *       )
     *   ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function update(Request $request, Person $person)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'age' => 'sometimes|integer|min:0|max:150',
            'location' => 'nullable|string|max:255',
            'add_pictures.*' => 'nullable|image|max:5120',
            'remove_pictures' => 'nullable|array',
            'remove_pictures.*' => 'string',
        ]);

        $pictures = $person->pictures ?? [];

        if ($request->hasFile('add_pictures')) {
            foreach ($request->file('add_pictures') as $file) {
                $pictures[] = $file->store('people', 'public');
            }
        }

        if (!empty($data['remove_pictures'])) {
            foreach ($data['remove_pictures'] as $rem) {
                if (in_array($rem, $pictures)) {
                    Storage::disk('public')->delete($rem);
                    $pictures = array_values(array_diff($pictures, [$rem]));
                }
            }
        }

        $person->update([
            'name' => $data['name'] ?? $person->name,
            'age' => $data['age'] ?? $person->age,
            'location' => $data['location'] ?? $person->location,
            'pictures' => $pictures,
        ]);

        return response()->json($person);
    }

    /**
     * @OA\Get(
     *      path="/api/people/{person}",
     *      tags={"People"},
     *      summary="show single person",
     *      security={{ "bearerAuth": {} }},
     *     @OA\Parameter(name="person", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function show(Person $person)
    {
        return response()->json($person);
    }

    /**
     * @OA\Delete(
     *      path="/api/people/{person}",
     *      tags={"People"},
     *      summary="delete person",
     *      security={{ "bearerAuth": {} }},
     *     @OA\Parameter(name="person", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function destroy(Person $person)
    {
        foreach ($person->pictures ?? [] as $p) {
            Storage::disk('public')->delete($p);
        }
        $person->delete();
        return response()->json(['message' => 'deleted']);
    }
}
