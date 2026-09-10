<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SystemConfigController extends Controller
{
    /**
     * Display all system configurations.
     */
    public function index(Request $request)
    {
        $query = SystemConfig::query();

        if ($request->group) {
            $query->where('group', $request->group);
        }

        if ($request->public_only) {
            $query->where('is_public', true);
        }

        $configs = $query->orderBy('group')->orderBy('key')->get();

        return response()->json([
            'success' => true,
            'data' => $configs,
        ]);
    }

    /**
     * Store a new system configuration.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'key' => 'required|string|unique:system_configs,key',
            'value' => 'required',
            'group' => 'nullable|string',
            'type' => 'sometimes|in:string,integer,boolean,json',
            'is_public' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $type = $request->type ?? 'string';
        $value = $request->value;

        // Convert value based on type
        if ($type === 'boolean') {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } elseif ($type === 'integer') {
            $value = (int) $value;
        } elseif ($type === 'json') {
            $value = is_string($value) ? json_decode($value, true) : $value;
        }

        $config = SystemConfig::setValue(
            $request->key,
            $value,
            $request->group ?? 'general',
            $type,
            $request->is_public ?? false
        );

        return response()->json([
            'success' => true,
            'message' => 'System configuration created successfully',
            'data' => $config,
        ], 201);
    }

    /**
     * Display the specified system configuration.
     */
    public function show($key)
    {
        $config = SystemConfig::where('key', $key)->first();

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Update the specified system configuration.
     */
    public function update(Request $request, $key)
    {
        $config = SystemConfig::where('key', $key)->first();

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'value' => 'required',
            'group' => 'nullable|string',
            'type' => 'sometimes|in:string,integer,boolean,json',
            'is_public' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $type = $request->type ?? $config->type;
        $value = $request->value;

        // Convert value based on type
        if ($type === 'boolean') {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } elseif ($type === 'integer') {
            $value = (int) $value;
        } elseif ($type === 'json') {
            $value = is_string($value) ? json_decode($value, true) : $value;
        }

        $config = SystemConfig::setValue(
            $key,
            $value,
            $request->group ?? $config->group,
            $type,
            $request->is_public ?? $config->is_public
        );

        return response()->json([
            'success' => true,
            'message' => 'System configuration updated successfully',
            'data' => $config,
        ]);
    }

    /**
     * Remove the specified system configuration.
     */
    public function destroy($key)
    {
        $config = SystemConfig::where('key', $key)->first();

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration not found',
            ], 404);
        }

        $config->delete();
        SystemConfig::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'System configuration deleted successfully',
        ]);
    }

    /**
     * Get public system configurations (for frontend).
     */
    public function public()
    {
        $configs = SystemConfig::where('is_public', true)
            ->get()
            ->mapWithKeys(function ($config) {
                return [$config->key => $config->typed_value];
            });

        return response()->json([
            'success' => true,
            'data' => $configs,
        ]);
    }

    /**
     * Bulk update system configurations.
     */
    public function bulkUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'configs' => 'required|array',
            'configs.*.key' => 'required|string',
            'configs.*.value' => 'required',
            'configs.*.type' => 'sometimes|in:string,integer,boolean,json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $updated = [];
        foreach ($request->configs as $configData) {
            $type = $configData['type'] ?? 'string';
            $value = $configData['value'];

            if ($type === 'boolean') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($type === 'integer') {
                $value = (int) $value;
            } elseif ($type === 'json') {
                $value = is_string($value) ? json_decode($value, true) : $value;
            }

            $config = SystemConfig::setValue(
                $configData['key'],
                $value,
                $configData['group'] ?? 'general',
                $type,
                $configData['is_public'] ?? false
            );
            $updated[] = $config;
        }

        return response()->json([
            'success' => true,
            'message' => 'System configurations updated successfully',
            'data' => $updated,
        ]);
    }
}