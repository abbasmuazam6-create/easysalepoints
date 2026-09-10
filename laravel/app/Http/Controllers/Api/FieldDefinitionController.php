<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FieldDefinition;
use App\Models\ShopType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FieldDefinitionController extends Controller
{
    /**
     * Display a listing of field definitions.
     */
    public function index(Request $request)
    {
        $query = FieldDefinition::with('shopType');

        if ($request->shop_type_id) {
            $query->where('shop_type_id', $request->shop_type_id);
        }

        if ($request->field_group) {
            $query->where('field_group', $request->field_group);
        }

        if ($request->visible_only) {
            $query->where('is_visible', true);
        }

        $fields = $query->orderBy('sort_order')->orderBy('field_label')->get();

        return response()->json([
            'success' => true,
            'data' => $fields,
        ]);
    }

    /**
     * Store a newly created field definition.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'shop_type_id' => 'required|exists:shop_types,id',
            'field_key' => 'required|string|unique:field_definitions,field_key,NULL,id,shop_type_id,' . $request->shop_type_id,
            'field_label' => 'required|string|max:255',
            'field_type' => 'required|in:text,number,select,multiselect,date,datetime,json,boolean,textarea',
            'field_group' => 'nullable|string',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'is_searchable' => 'boolean',
            'options' => 'nullable|json',
            'validation_rules' => 'nullable|json',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $field = FieldDefinition::create([
            'shop_type_id' => $request->shop_type_id,
            'field_key' => $request->field_key,
            'field_label' => $request->field_label,
            'field_type' => $request->field_type,
            'field_group' => $request->field_group,
            'is_required' => $request->is_required ?? false,
            'is_visible' => $request->is_visible ?? true,
            'is_searchable' => $request->is_searchable ?? false,
            'options' => $request->options ? json_decode($request->options, true) : null,
            'validation_rules' => $request->validation_rules ? json_decode($request->validation_rules, true) : null,
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Field definition created successfully',
            'data' => $field->load('shopType'),
        ], 201);
    }

    /**
     * Display the specified field definition.
     */
    public function show($id)
    {
        $field = FieldDefinition::with('shopType')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $field,
        ]);
    }

    /**
     * Update the specified field definition.
     */
    public function update(Request $request, $id)
    {
        $field = FieldDefinition::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'field_label' => 'sometimes|string|max:255',
            'field_type' => 'sometimes|in:text,number,select,multiselect,date,datetime,json,boolean,textarea',
            'field_group' => 'nullable|string',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'is_searchable' => 'boolean',
            'options' => 'nullable|json',
            'validation_rules' => 'nullable|json',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [];
        if ($request->has('field_label')) $data['field_label'] = $request->field_label;
        if ($request->has('field_type')) $data['field_type'] = $request->field_type;
        if ($request->has('field_group')) $data['field_group'] = $request->field_group;
        if ($request->has('is_required')) $data['is_required'] = $request->is_required;
        if ($request->has('is_visible')) $data['is_visible'] = $request->is_visible;
        if ($request->has('is_searchable')) $data['is_searchable'] = $request->is_searchable;
        if ($request->has('options')) {
            $data['options'] = $request->options ? json_decode($request->options, true) : null;
        }
        if ($request->has('validation_rules')) {
            $data['validation_rules'] = $request->validation_rules ? json_decode($request->validation_rules, true) : null;
        }
        if ($request->has('sort_order')) $data['sort_order'] = $request->sort_order;

        $field->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Field definition updated successfully',
            'data' => $field->load('shopType'),
        ]);
    }

    /**
     * Remove the specified field definition.
     */
    public function destroy($id)
    {
        $field = FieldDefinition::findOrFail($id);
        $field->delete();

        return response()->json([
            'success' => true,
            'message' => 'Field definition deleted successfully',
        ]);
    }

    /**
     * Get field definitions grouped by field_group.
     */
    public function grouped(Request $request)
    {
        $query = FieldDefinition::with('shopType');

        if ($request->shop_type_id) {
            $query->where('shop_type_id', $request->shop_type_id);
        }

        $fields = $query->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('field_label')
            ->get();

        $grouped = $fields->groupBy('field_group')->map(function ($items, $group) {
            return [
                'group' => $group,
                'fields' => $items,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $grouped,
        ]);
    }
}