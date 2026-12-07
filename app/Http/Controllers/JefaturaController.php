<?php

namespace App\Http\Controllers;

use App\Models\Estamento;
use App\Models\GenJefatura;
use App\Models\GenServicio;
use App\Models\UserPortal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JefaturaController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless((int) $request->user()->id_perfil === 1, 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $input = $request->validate(['q' => 'nullable|string|max:200', 'editar' => 'nullable|integer']);
        $search = trim($input['q'] ?? '');

        return response()->view('jefaturas.index', [
            'jefaturas' => GenJefatura::with(['usuario', 'servicio', 'estamento'])
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->whereHas('usuario', fn ($user) => $user->where('nombre', 'like', '%'.$search.'%')->orWhere('rut', 'like', '%'.$search.'%'))
                        ->orWhereHas('servicio', fn ($unit) => $unit->where('tx_descripcion', 'like', '%'.$search.'%'));
                }))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'editing' => isset($input['editar']) ? GenJefatura::findOrFail($input['editar']) : null,
            'servicios' => GenServicio::orderBy('tx_descripcion')->get(['id', 'tx_descripcion', 'bo_estado']),
            'usuarios' => UserPortal::orderBy('nombre')->get(['id', 'nombre', 'rut']),
            'estamentos' => Estamento::orderBy('tx_descripcion')->get(['id', 'tx_descripcion']),
            'search' => $search,
            'ip' => $request->ip(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        return $this->save($request, new GenJefatura);
    }

    public function update(Request $request, GenJefatura $jefatura)
    {
        $this->authorizeAdmin($request);
        return $this->save($request, $jefatura);
    }

    private function save(Request $request, GenJefatura $jefatura)
    {
        $data = $request->validate([
            'servicio_id' => ['required', 'integer', Rule::exists('generales.gen_servicio', 'id')],
            'user_id' => ['required', 'integer', Rule::exists('generales.users', 'id')->whereNull('deleted_at')],
            'estamento_id' => ['required', 'integer', Rule::exists('generales.gen_titulo_profesional', 'id')],
            'tipo_jefatura_id' => ['required', 'integer', Rule::in([1, 2])],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'exists' => 'El valor seleccionado para :attribute no es válido.',
            'in' => 'El valor seleccionado para :attribute no es válido.',
        ], [
            'servicio_id' => 'Unidad',
            'user_id' => 'Funcionario',
            'estamento_id' => 'Estamento',
            'tipo_jefatura_id' => 'Tipo de jefatura',
        ]);
        $duplicate = GenJefatura::where($data)
            ->when($jefatura->exists, fn ($query) => $query->where('id', '!=', $jefatura->id))->exists();
        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'user_id' => 'Esta jefatura ya está asignada a la unidad con el mismo estamento y tipo.',
            ]);
        }
        foreach ($data as $field => $value) {
            $jefatura->{$field} = $value;
        }
        $jefatura->bo_estado = 1;
        $jefatura->save();

        return to_route('jefaturas.index')->with('status', 'Jefatura guardada correctamente.');
    }

    public function destroy(Request $request, GenJefatura $jefatura)
    {
        $this->authorizeAdmin($request);
        $jefatura->delete();

        return to_route('jefaturas.index')->with('status', 'Asignación de jefatura eliminada correctamente.');
    }
}
