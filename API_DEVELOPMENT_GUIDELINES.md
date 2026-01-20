# API Development Guidelines

## Overview
This document outlines the standardized patterns and conventions for creating API endpoints in this Laravel project. Follow these guidelines for consistency, maintainability, and best practices.

---

## 1. Response Structure

### Standard Response Format
Every API endpoint MUST return a JSON response with the following structure:

```php
return response()->json([
    'status' => $status,      // "0" for error, "1" for success, "3" for warning
    'message' => $message,    // Human-readable message
    'errors' => (object)$errors,  // Validation/error details (always cast to object)
    'oData' => (object)$o_data    // Response data (always cast to object)
]);
```

### Status Codes
- `"0"` - Error/Failure
- `"1"` - Success
- `"3"` - Warning (e.g., coupon invalid but request processed)

### Variable Initialization
Always initialize response variables at the beginning of each method:

```php
$status = "0";
$message = "";
$errors = [];
$o_data = [];
```

### Response Data Formatting
- Always cast arrays to objects using `(object)` before returning
- Use `convert_all_elements_to_string()` helper for data arrays
- Return empty objects `(object)[]` instead of null when no data

---

## 2. Input Validation

### Validation Rules
Define validation rules using Laravel's Validator:

```php
$rules = [
    'access_token' => 'nullable|string',           // For authenticated endpoints
    'device_cart_id' => 'required|string',         // For guest/device identification
    'product_id' => 'required|exists:products,id', // Validate foreign keys
    'quantity' => 'required|integer|min:1',        // Numeric constraints
    'email' => 'nullable|email|max:255',           // Format validation
    'note' => 'nullable|string|max:500',           // Optional fields
];
```

### Validation Process
```php
$validator = Validator::make($request->all(), $rules);

if ($validator->fails()) {
    $status = "0";  
    $message = "Validation errors occurred.";
    $errors = $validator->errors();
    
    return response()->json([
        'status' => $status,
        'message' => $message,
        'errors' => (object)$errors,
        'oData' => (object)$o_data
    ]);
}
```

### Common Validation Patterns
- **User Authentication**: Use `validateAccesToken()` or `processAccesToken()` helpers
- **Foreign Keys**: Always validate with `exists:table,column`
- **Numeric Ranges**: Use `min:X`, `max:Y`, `between:X,Y`
- **Enums**: Use `in:value1,value2,value3` or config references
- **Conditionals**: Use `required_without`, `required_if`, etc.

---

## 3. Model Interactions

### Querying Models
```php
// Single record
$product = ProductModel::find($request->product_id);
$user = User::findOrFail($user_id); // Throws 404 if not found

// With relationships
$tempOrder = TempOrder::with(['items', 'user'])->find($id);

// Conditional queries
$cart = Cart::where('user_id', $user_id)
    ->where('product_id', $request->product_id)
    ->first();

// Multiple conditions
$where = [
    'device_cart_id' => $request->device_cart_id,
    'product_id' => $request->product_id,
    'store_user_id' => $request->store_user_id,
];
$cartItem = Cart::where($where)->first();
```

### Creating Records
```php
$cart = new Cart();
$cart->user_id = $user_id;
$cart->product_id = $request->input('product_id');
$cart->quantity = $request->input('quantity');
$cart->device_cart_id = $request->input('device_cart_id');
$cart->save();
```

### Updating Records
```php
// Direct update
$cartItem->quantity += $request->input('quantity');
$cartItem->updated_at = gmdate('Y-m-d H:i:s');
$cartItem->save();

// Mass update
Cart::where($where)->update(['quantity' => $newQuantity]);

// Increment/Decrement
ProductModel::where('id', $product_id)->increment('sold_count', $quantity);
```

### Deleting Records
```php
// Single record
$cartItem->delete();

// Conditional delete
Cart::where('device_cart_id', $device_cart_id)->delete();
```

---

## 4. Service Layer Usage

### When to Use Services
- Complex business logic
- Reusable calculations
- Multi-step operations
- Third-party integrations

### Service Pattern
```php
// Instantiate service
$cartService = new CartService();

// Call service methods
$cartData = $cartService->getCartDetailsBySeller($user_id, $device_cart_id);

// Pass parameters to services
$cartService->shipping_address_id = $shipping_address_id;
$result = $cartService->processCheckout();
```

### Common Services
- `CartService` - Cart operations and calculations
- `CouponService` - Coupon validation and application
- `WalletService` - Wallet balance operations
- `DeliveryService` - Shipping calculations

---

## 5. Database Transactions

### When to Use Transactions
- Multiple database operations that must succeed together
- Financial operations
- Order processing
- Inventory updates

### Transaction Pattern
```php
DB::beginTransaction();
try {
    // Perform multiple database operations
    $order = $this->createOrder($data);
    $this->createOrderItems($order, $items);
    $this->updateInventory($items);
    
    // Commit if all successful
    DB::commit();
    
    $status = "1";
    $message = "Order created successfully.";
    
} catch (\Exception $e) {
    // Rollback on any error
    DB::rollBack();
    
    $status = "0";
    $message = "Failed to create order: " . $e->getMessage();
    $errors = ['exception' => [$e->getMessage()]];
}
```

---

## 6. Authentication & Authorization

### User Authentication
```php
// For optional authentication (guest allowed)
$user_id = processAccesToken($request->access_token);
if ($user_id > 0) {
    $where['user_id'] = $user_id;
} else {
    $where['user_id'] = 0; // Guest user
}

// For required authentication
$user_id = validateAccesToken($request->access_token);
if (!$user_id) {
    $status = "0";
    $message = "You need to be logged in.";
    return response()->json([...]);
}
```

### User Context
```php
// Get full user object
$user = User::find($user_id);

// Check user properties
if ($vendor->is_available == 0) {
    $status = "0";
    $message = "The vendor is currently unavailable.";
    return response()->json([...]);
}
```

---

## 7. Business Logic Validation

### Stock Validation Example
```php
// Check product stock
$product = ProductModel::find($request->product_id);
if (!$product || $product->stock_quantity < $request->quantity) {
    $status = "0";
    $message = "Insufficient stock available.";
    $errors = ['quantity' => 'Insufficient stock available.'];
    return response()->json([...]);
}

// Check sold quantity
$soldQuantity = OrderItem::where('product_id', $request->product_id)
    ->whereNotIn('status', [
        config('global.order_status_cancelled'), 
        config('global.order_status_rejected')
    ])
    ->sum('quantity');
    
$availableStock = $product->stock_quantity - $soldQuantity;
```

### Conditional Logic
```php
// Quantity replacement logic
if ($request->input('quantity_replace', 0) == 1) {
    // Replace the quantity
    $cartItem->quantity = $request->input('quantity');
} else {
    // Add to existing quantity
    $cartItem->quantity += $request->input('quantity');
}
```

---

## 8. Error Handling

### Error Message Structure
```php
// Single field error
$errors = [
    'field_name' => ['Error message here.']
];

// Multiple field errors
$errors = [
    'email' => ['Invalid email format.'],
    'password' => ['Password must be at least 8 characters.']
];

// Generic error
$errors = [
    'general' => ['An unexpected error occurred.']
];
```

### Exception Handling
```php
try {
    // Risky operation
    $result = $this->processPayment($order);
} catch (\Exception $e) {
    $status = "0";
    $message = "Payment processing failed: " . $e->getMessage();
    $errors = [
        'payment' => [$e->getMessage()],
        'line' => [$e->getLine()]
    ];
}
```

---

## 9. Data Formatting

### String Conversion
```php
// Convert all numeric values to strings for API response
$o_data = convert_all_elements_to_string($data);

// With nested objects
$o_data = convert_all_elements_to_string($order->toArray(), true);
```

### Number Formatting
```php
// Remove commas from numbers
$subtotal = str_replace(',', '', $cartData['overall_summary']['subtotal']);

// Round decimals
$grandTotal = round($total, 2);
```

### Date/Time Formatting
```php
// GMT timestamp
$cart->updated_at = gmdate('Y-m-d H:i:s');

// Laravel timestamp
$order->created_at = now();

// Specific format
$expiryDate = $tempOrder->expires_at->format('Y-m-d H:i:s');
```

---

## 10. Configuration Usage

### Global Configuration
```php
// Use config values instead of hardcoding
$paymentMethod = config('global.payment_type_card');
$orderStatus = config('global.order_status_pending');
$prefix = config('global.sale_order_prefix');

// Validation with config
'payment_method' => 'required|integer|in:' . 
    config('global.payment_type_card') . ',' . 
    config('global.payment_type_cash'),
```

---

## 11. Helper Functions

### Common Helpers
```php
// Authentication helpers
$user_id = processAccesToken($token);  // Returns 0 if invalid
$user_id = validateAccesToken($token); // Returns user_id or false

// Data conversion
$stringData = convert_all_elements_to_string($array);

// Status constants (if defined)
ORDER_STATUS_PENDING
ORDER_STATUS_CANCELLED
```

---

## 12. Background Jobs

### Async Task Execution
```php
// Execute artisan commands in background
exec("php " . base_path() . "/artisan app:send-order-notification " . 
     $order->id . " > /dev/null 2>&1 & ");
```

---

## 13. Request Input Handling

### Accessing Input
```php
// With default value
$isBuyNow = $request->is_buy_now ?? 0;
$note = $request->input('note', null);

// Check if input exists
if ($request->has('temp_order_id')) {
    $tempOrderId = $request->temp_order_id;
}

// Input with validation
$quantity = $request->input('quantity');
```

---

## 14. Response Data Structure Examples

### Single Item Response
```php
$o_data = [
    'order_id' => (string)$order->id,
    'order_number' => $order->order_number,
    'status' => $order->status,
    'total' => (string)$order->grand_total,
];
```

### List Response
```php
$o_data = [
    'items' => convert_all_elements_to_string($items),
    'total_count' => (string)$totalCount,
    'page' => (string)$currentPage,
    'per_page' => (string)$perPage,
];
```

### Nested Response
```php
$o_data = [
    'order' => convert_all_elements_to_string($order->toArray()),
    'items' => $order->items->map(function($item) {
        return convert_all_elements_to_string($item->toArray());
    }),
    'summary' => [
        'subtotal' => (string)$subtotal,
        'tax' => (string)$tax,
        'total' => (string)$total,
    ],
];
```

---

## 15. Method Organization Pattern

### Standard Method Structure
```php
public function method_name(Request $request)
{
    // 1. Initialize response variables
    $status = "0";
    $message = "";
    $errors = [];
    $o_data = [];
    
    // 2. Define validation rules
    $rules = [
        // validation rules
    ];
    
    // 3. Validate input
    $validator = Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        $status = "0";
        $message = "Validation errors occurred.";
        $errors = $validator->errors();
    } else {
        // 4. Extract and process input
        $user_id = validateAccesToken($request->access_token);
        
        // 5. Business logic
        try {
            // Main logic here
            
            $status = "1";
            $message = "Operation successful.";
            $o_data = [...];
            
        } catch (\Exception $e) {
            $status = "0";
            $message = "Operation failed: " . $e->getMessage();
            $errors = ['exception' => [$e->getMessage()]];
        }
    }
    
    // 6. Return standardized response
    return response()->json([
        'status' => $status,
        'message' => $message,
        'errors' => (object)$errors,
        'oData' => (object)$o_data
    ]);
}
```

---

## 16. Private Helper Methods

### Creating Private Methods
```php
/**
 * Create a temporary order record
 *
 * @param int $userId
 * @param array $cartData
 * @param Request $request
 * @return TempOrder
 */
private function createTempOrder($userId, $cartData, $request)
{
    $tempOrder = new TempOrder();
    // ... implementation
    return $tempOrder;
}
```

---

## 17. Common Patterns Checklist

### Before Creating Any API Endpoint:
- [ ] Initialize response variables (`$status`, `$message`, `$errors`, `$o_data`)
- [ ] Define validation rules array
- [ ] Validate input using `Validator::make()`
- [ ] Handle validation failures with proper error structure
- [ ] Use authentication helpers appropriately
- [ ] Implement business logic with proper error handling
- [ ] Use transactions for multi-step database operations
- [ ] Convert response data to strings using helper functions
- [ ] Cast arrays to objects in final response
- [ ] Return standardized JSON response structure
- [ ] Add PHPDoc comments for private methods
- [ ] Use config values instead of hardcoded constants
- [ ] Handle exceptions with try-catch blocks
- [ ] Log important operations (if applicable)

---

## 18. Naming Conventions

### Methods
- Use snake_case: `add_to_cart`, `get_cart_details`
- Prefix with verb: `create_`, `update_`, `delete_`, `get_`

### Variables
- Use snake_case: `$user_id`, `$device_cart_id`, `$cart_data`
- Descriptive names: `$availableStock` not `$stock`

### Models
- PascalCase with descriptive names: `ProductModel`, `TempOrder`, `OrderItem`

---

## Example: Complete API Endpoint

```php
public function add_to_cart(Request $request)
{
    $status = "0";
    $message = "";
    $errors = [];
    $o_data = [];
    
    $rules = [
        'access_token' => 'nullable',
        'device_cart_id' => 'required',
        'product_id' => 'required|exists:products,id',
        'quantity' => 'required|integer|min:1',
        'store_user_id' => 'required|integer',
    ];
    
    $validator = Validator::make($request->all(), $rules);
    
    if ($validator->fails()) {
        $status = "0";
        $message = "Validation errors occurred.";
        $errors = $validator->errors();
    } else {
        $user_id = processAccesToken($request->access_token);
        
        // Check stock
        $product = ProductModel::find($request->product_id);
        if (!$product || $product->stock_quantity < $request->quantity) {
            $status = "0";
            $message = "Insufficient stock available.";
            $errors = ['quantity' => ['Insufficient stock.']];
        } else {
            // Add to cart
            $cart = new Cart();
            $cart->user_id = $user_id;
            $cart->product_id = $request->product_id;
            $cart->quantity = $request->quantity;
            $cart->device_cart_id = $request->device_cart_id;
            $cart->store_user_id = $request->store_user_id;
            $cart->save();
            
            $status = "1";
            $message = "Product added to cart successfully.";
            
            // Get updated cart
            $cartService = new CartService();
            $o_data = $cartService->getCartDetailsBySeller($user_id, $request->device_cart_id);
        }
    }
    
    return response()->json([
        'status' => $status,
        'message' => $message,
        'errors' => (object)$errors,
        'oData' => (object)$o_data
    ]);
}
```

---

## Notes
- Always prioritize consistency over personal preference
- Follow these patterns even for simple endpoints
- Update this document when new patterns emerge
- Review this document before starting new API endpoints
