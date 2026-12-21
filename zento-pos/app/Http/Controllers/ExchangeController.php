<?php

namespace App\Http\Controllers;

use App\Services\TableExchange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExchangeController extends Controller
{
    public function export(Request $request, TableExchange $exchange): StreamedResponse
    {
        $type = $this->type($request);
        $this->guard($type, false);

        $categoryId = $type === 'products' && $request->filled('category') ? $request->integer('category') : null;

        return $exchange->export($type, $categoryId);
    }

    public function upload(Request $request, TableExchange $exchange): RedirectResponse
    {
        $type = $this->type($request);
        $this->guard($type, true);
        $request->validate([
            'file' => ['required', 'file', 'max:2048'],
        ]);
        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages(['file' => 'Upload a CSV file.']);
        }

        $preview = $exchange->preview($type, $request->file('file'), $request->user(), $type === 'products' && $request->filled('category') ? $request->integer('category') : null);
        if ($preview['ready']) {
            $message = $exchange->commit($type, $preview['token'], $preview['suggested'], $request->user());

            return redirect()->route($type.'.index')->with('success', $message);
        }

        return redirect()->route($type.'.import.map', $preview['token']);
    }

    public function map(Request $request, string $token, TableExchange $exchange): View
    {
        $type = $this->type($request);
        $this->guard($type, true);

        return view('exchange.map', [
            'type' => $type,
            'token' => $token,
            'sheet' => $exchange->sheet($token, request()->user()),
            'fields' => $exchange->fields($type),
        ]);
    }

    public function commit(Request $request, string $token, TableExchange $exchange): RedirectResponse
    {
        $type = $this->type($request);
        $this->guard($type, true);
        $data = $request->validate([
            'map' => ['required', 'array'],
            'map.*' => ['nullable', 'string'],
        ]);
        $message = $exchange->commit($type, $token, $data['map'], $request->user());

        return redirect()->route($type.'.index')->with('success', $message);
    }

    private function type(Request $request): string
    {
        $name = (string) $request->route()?->getName();

        return match (true) {
            str_starts_with($name, 'products.') => 'products',
            str_starts_with($name, 'customers.') => 'customers',
            str_starts_with($name, 'expenses.') => 'expenses',
            str_starts_with($name, 'dealers.') => 'dealers',
            str_starts_with($name, 'inventory.') => 'inventory',
            default => abort(404),
        };
    }

    private function guard(string $type, bool $writing): void
    {
        $permission = match ($type) {
            'products' => $writing ? 'products.manage' : 'products.view',
            'customers' => $writing ? 'customers.manage' : 'customers.view',
            'expenses' => 'expenses.manage',
            'dealers' => $writing ? 'dealers.manage' : 'dealers.view',
            'inventory' => $writing ? 'inventory.manage' : 'inventory.view',
            default => null,
        };
        abort_unless($permission && auth()->user()?->hasPermission($permission), $permission ? 403 : 404);
    }
}
