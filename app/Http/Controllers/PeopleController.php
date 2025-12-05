<?php

namespace App\Http\Controllers;

use App\Models\People;
use Illuminate\Http\Request;

/**
 * @OA\Info(
 *      version="1.0.0",
 *      title="API Documentation",
 *      description="",
 *      @OA\Contact(
 *          email="contact@example.com"
 *      )
 * )
 */
class PeopleController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/people",
     *     tags={"People"},
     *     summary="Get list of people",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function index()
    {
        return People::all();
    }

    /**
     * @OA\Put(
     *     path="/api/people",
     *     tags={"People"},
     *     summary="Put data of people",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'age' => 'required|integer',
            'picture' => 'nullable|image|max:4096',
            'location' => 'nullable|string'
        ]);

        if ($request->hasFile('picture')) {
            $validated['picture'] = $request->file('picture')->store('people', 'public');
        }

        return People::create($validated);
    }

    /**
     * @OA\Post(
     *     path="/api/people/{id}",
     *     tags={"People"},
     *     summary="Get detail of people",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function show($id)
    {
        return People::findOrFail($id);
    }

    /**
     * @OA\Patch(
     *     path="/api/people",
     *     tags={"People"},
     *     summary="Patch data of people",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $person = People::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string',
            'age' => 'sometimes|integer',
            'picture' => 'nullable|image|max:4096',
            'location' => 'sometimes|string'
        ]);

        if ($request->hasFile('picture')) {
            $validated['picture'] = $request->file('picture')->store('people', 'public');
        }

        $person->update($validated);

        return $person;
    }

    /**
     * @OA\DELETE(
     *     path="/api/people",
     *     tags={"People"},
     *     summary="Delete data of people",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    public function destroy($id)
    {
        $person = People::findOrFail($id);
        $person->delete();

        return response()->json(['message' => 'People deleted']);
    }
}
