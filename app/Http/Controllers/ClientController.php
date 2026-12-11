<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Invoicing\ClientsIndexRequest;
use App\Http\Requests\Invoicing\StoreClientRequest;
use App\Http\Requests\Invoicing\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Models\Team;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the clients directory for the authenticated user.
     */
    public function index(ClientsIndexRequest $request): Response
    {
        $this->authorize('viewAny', Client::class);

        $validated = $request->validated();
        $teamId = isset($validated['team_id']) ? (int) $validated['team_id'] : null;

        $clients = Client::query()
            ->visibleTo($request->user())
            ->when($teamId !== null, fn ($query) => $query->where('team_id', $teamId))
            ->orderBy('name')
            ->get();

        return Inertia::render('clients/index', [
            'clients' => ClientResource::collection($clients)->resolve($request),
        ]);
    }

    /**
     * Create a new client within the given team.
     */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        $team = Team::findOrFail($request->integer('team_id'));

        $this->authorize('create', [Client::class, $team]);

        Client::query()->create($request->validated());

        return back();
    }

    /**
     * Update the given client.
     */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $client->update($request->validated());

        return back();
    }

    /**
     * Delete the given client, unless it already has invoices.
     */
    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        if ($client->invoices()->exists()) {
            return back()->with('error', 'Clients with invoices cannot be deleted.');
        }

        $client->delete();

        return back();
    }
}
