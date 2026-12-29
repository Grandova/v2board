<?php

namespace App\Http\Controllers\V1\Admin\Server;

use App\Http\Controllers\Controller;
use App\Models\ServerLueur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LueurController extends Controller
{
    public function save(Request $request)
    {
        $id = $request->input('id');
        $params = $request->validate([
            'show' => 'sometimes|in:0,1',
            'name' => 'required|string|max:255|not_regex:/\p{Cc}/u',
            'group_id' => 'required|array',
            'group_id.*' => 'required|integer|min:1',
            'route_id' => 'nullable|array',
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('v2_server_lueur', 'id')->whereNull('parent_id')->whereNot('id', (int)$id)
            ],
            'host' => 'required|string|regex:/^.{1,255}$/|not_regex:/[\s\p{Cc}]/u',
            'port' => 'required|integer|between:1,65535',
            'server_port' => 'required|integer|between:1,65535',
            'tags' => 'nullable|array',
            'rate' => 'required|regex:/^\d{1,8}(\.\d{1,2})?$/'
        ]);

        if ($id && isset($params['parent_id']) && ServerLueur::where('parent_id', $id)->exists()) {
            abort(422, '该节点存在子节点，无法设置父节点');
        }
        $server = $id ? ServerLueur::findOrFail($id) : new ServerLueur();
        return response(['data' => $server->fill($params)->save()]);
    }

    public function drop(Request $request)
    {
        $server = ServerLueur::findOrFail($request->input('id'));
        if (ServerLueur::where('parent_id', $server->id)->exists()) {
            abort(422, '该节点存在子节点，无法删除');
        }
        return response(['data' => $server->delete()]);
    }

    public function update(Request $request)
    {
        $params = $request->validate(['show' => 'required|in:0,1']);
        $server = ServerLueur::findOrFail($request->input('id'));
        return response(['data' => $server->update($params)]);
    }

    public function copy(Request $request)
    {
        $server = ServerLueur::findOrFail($request->input('id'))->replicate();
        $server->show = 0;
        return response(['data' => $server->save()]);
    }
}
