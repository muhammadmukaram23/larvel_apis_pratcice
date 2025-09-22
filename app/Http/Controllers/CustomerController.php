<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function getCustomers(Request $request)
    {
        try {
            // Get query params with defaults
            $page   = $request->query('page', 1);
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', null);

            $offset = ($page - 1) * $limit;

            // Base queries
            $baseQuery  = "SELECT customer_id, name, email, created_at FROM customers";
            $countQuery = "SELECT COUNT(*) as total FROM customers";

            $params = [];

            // If search provided, add conditions
            if (!empty($search)) {
                $condition = " WHERE name LIKE ? OR email LIKE ?";
                $baseQuery .= $condition;
                $countQuery .= $condition;
                $params = ["%$search%", "%$search%"];
            }

            // Get total count
            $totalRow = DB::selectOne($countQuery, $params);
            $total = $totalRow->total ?? 0;

            // Add pagination + order
            $query = $baseQuery . " ORDER BY created_at DESC LIMIT ? OFFSET ?";
            $customers = DB::select($query, array_merge($params, [$limit, $offset]));

            // Build paginated response
            $response = [
                'data' => $customers,
                'pagination' => [
                    'total' => $total,
                    'page' => (int)$page,
                    'limit' => (int)$limit,
                    'pages' => ceil($total / $limit)
                ]
            ];

            return response()->json([
                'status' => 'success',
                'message' => "Retrieved " . count($customers) . " customers",
                'data' => $response
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => "Database error: " . $e->getMessage()
            ], 500);
        }
    }
}
