<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProfessionalService;
use App\Models\PropertyAmenity;
use App\Traits\ApiResponse;
use App\Services\PropertySearchService;

class GeneralController extends Controller
{
    use ApiResponse;


    public function propertycat(PropertySearchService $searchService)
    {
        $catego = Category::get();
        $allCountry = $searchService->getCountry();

        $resp = [
            'property_category' => $catego,
            'allCountry' => $allCountry,
            'professionalServices' => ProfessionalService::get(),
            'propertyAmenities' => PropertyAmenity::get()
        ];
        return response()->json([
            'success' => true,
            'message' => 'All list of all property categories and countries',
            'data' => $resp,
        ], 201);
    }


    public function professionalServices()
    {
        return response()->json([
            'success' => true,
            'message' => 'All list of professional services created by the administrator',
            'data' => ProfessionalService::get(),
        ], 201);
    }


}
