<?php

namespace App\Http\Controllers;

use App\Models\AssetAssign;
use App\Models\CompanyAsset;
use Illuminate\Http\Request;

class AssetAssignController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetAssign::with('asset');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('asset_name', 'like', "%$s%")
                  ->orWhere('assigned_to', 'like', "%$s%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $assigns = $query->latest()->paginate(15);
        return view('asset-assigns.index', compact('assigns'));
    }

    public function create()
    {
        $assets = CompanyAsset::where('status', 1)->orderBy('asset_name')->get();
        return view('asset-assigns.create', compact('assets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id'    => 'required|exists:company_assets,id',
            'assigned_to' => 'nullable|string|max:255',
            'assign_date' => 'nullable|date',
            'return_date' => 'nullable|date|after_or_equal:assign_date',
            'status'      => 'required|in:0,1',
        ]);

        $asset = CompanyAsset::findOrFail($data['asset_id']);
        $data['asset_name'] = $asset->asset_name;

        AssetAssign::create($data);

        return redirect()->route('asset-assigns.index')
            ->with('success', 'Asset assigned successfully.');
    }

    public function show(AssetAssign $assetAssign)
    {
        $assetAssign->load('asset');
        return view('asset-assigns.show', compact('assetAssign'));
    }

    public function edit(AssetAssign $assetAssign)
    {
        $assets = CompanyAsset::orderBy('asset_name')->get();
        return view('asset-assigns.edit', compact('assetAssign', 'assets'));
    }

    public function update(Request $request, AssetAssign $assetAssign)
    {
        $data = $request->validate([
            'asset_id'    => 'required|exists:company_assets,id',
            'assigned_to' => 'nullable|string|max:255',
            'assign_date' => 'nullable|date',
            'return_date' => 'nullable|date|after_or_equal:assign_date',
            'status'      => 'required|in:0,1',
        ]);

        $asset = CompanyAsset::findOrFail($data['asset_id']);
        $data['asset_name'] = $asset->asset_name;

        $assetAssign->update($data);

        return redirect()->route('asset-assigns.index')
            ->with('success', 'Assign updated successfully.');
    }

    public function destroy(AssetAssign $assetAssign)
    {
        $assetAssign->delete();
        return back()->with('success', 'Assign deleted.');
    }
}