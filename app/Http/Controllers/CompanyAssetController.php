<?php

namespace App\Http\Controllers;

use App\Models\CompanyAsset;
use Illuminate\Http\Request;

class CompanyAssetController extends Controller
{
    public function index(Request $request)
    {
        $query = CompanyAsset::with('currentAssign');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('asset_name', 'like', "%{$s}%")
                  ->orWhere('asset_code', 'like', "%{$s}%")
                  ->orWhere('serial_number', 'like', "%{$s}%")
                  ->orWhere('category', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $assets = $query->latest()->paginate(15)->withQueryString();

        return view('company-assets.index', compact('assets'));
    }

    public function create()
    {
        return view('company-assets.create');
    }

    public function store(Request $request)
    {
        CompanyAsset::create($this->validated($request));

        return redirect()->route('company-assets.index')
            ->with('success', 'Asset added successfully.');
    }

    public function show(CompanyAsset $companyAsset)
    {
        $companyAsset->load(['assigns', 'currentAssign']);

        return view('company-assets.show', [
            'asset'        => $companyAsset,
            'companyAsset' => $companyAsset,
        ]);
    }

    public function edit(CompanyAsset $companyAsset)
    {
        return view('company-assets.edit', [
            'asset'        => $companyAsset,
            'companyAsset' => $companyAsset,
        ]);
    }

    public function update(Request $request, CompanyAsset $companyAsset)
    {
        $companyAsset->update($this->validated($request, $companyAsset->id));

        return redirect()->route('company-assets.index')
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(CompanyAsset $companyAsset)
    {
        if ($companyAsset->currentAssign()->exists()) {
            return redirect()->route('company-assets.index')
                ->with('error', 'This asset is currently assigned. Return it before deleting.');
        }

        $companyAsset->delete();

        return redirect()->route('company-assets.index')
            ->with('success', 'Asset deleted successfully.');
    }

    private function validated(Request $request, $id = null): array
    {
        return $request->validate([
            'asset_code'    => 'required|string|max:100|unique:company_assets,asset_code,' . $id . ',id,deleted_at,NULL',
            'asset_name'    => 'required|string|max:255',
            'category'      => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:150',
            'status'        => 'required|integer|min:0|max:9',
        ]);
    }
}