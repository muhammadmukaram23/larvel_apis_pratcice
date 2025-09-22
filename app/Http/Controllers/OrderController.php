<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function getOrders(Request $request)
    {
        try {
            // Get query params with defaults
            $page       = $request->query('page', 1);
            $limit      = $request->query('limit', 10);
            $status     = $request->query('status', null);
            $customerId = $request->query('customer_id', null);
            $search     = $request->query('search', null);

            $offset = ($page - 1) * $limit;

            // Base query
            $baseQuery = "
                SELECT o.order_id, o.customer_id, o.guest_name, o.guest_email,
                       o.total_amount, o.status, o.created_at,
                       COUNT(oi.order_item_id) as items_count
                FROM orders o
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
            ";

            // Count query
            $countQuery = "SELECT COUNT(DISTINCT o.order_id) as total FROM orders o";

            $conditions = [];
            $params = [];

            if (!empty($status)) {
                $conditions[] = "o.status = ?";
                $params[] = $status;
            }

            if (!empty($customerId)) {
                $conditions[] = "o.customer_id = ?";
                $params[] = $customerId;
            }

            if (!empty($search)) {
                $conditions[] = "(o.guest_name LIKE ? OR o.guest_email LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            // Apply WHERE if conditions exist
            $whereClause = "";
            if (!empty($conditions)) {
                $whereClause = " WHERE " . implode(" AND ", $conditions);
            }

            // Total count
            $totalRow = DB::selectOne($countQuery . $whereClause, $params);
            $total = $totalRow->total ?? 0;

            // Paginated orders
            $query = $baseQuery . $whereClause . " 
            GROUP BY o.order_id, o.customer_id, o.guest_name, o.guest_email, 
                     o.total_amount, o.status, o.created_at 
            ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
            $orders = DB::select($query, array_merge($params, [$limit, $offset]));

            // Response
            $response = [
                'data' => $orders,
                'pagination' => [
                    'total' => (int)$total,
                    'page' => (int)$page,
                    'limit' => (int)$limit,
                    'pages' => ceil($total / $limit)
                ]
            ];

            return response()->json([
                'status' => 'success',
                'message' => "Retrieved " . count($orders) . " orders",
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
