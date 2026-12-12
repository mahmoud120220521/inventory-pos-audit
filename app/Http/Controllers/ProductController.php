<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductFormRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class ProductController extends Controller implements HasMiddleware
{
    /**
     * @var Category
     */
    private $category;

    /**
     * @var Product
     */
    private $product;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:read product', only: ['index', 'show']),
            new Middleware('permission:create product', only: ['create', 'store']),
            new Middleware('permission:update product', only: ['edit', 'update']),
            new Middleware('permission:delete product', only: ['destroy', 'deleteOrRestore']),
        ];
    }

    /**
     * ProductController constructor.
     */
    public function __construct(Category $category, Product $product)
    {
        $this->category = $category;
        $this->product = $product;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $stockFilter = in_array($request->query('stock'), ['in_stock', 'low_stock', 'out_of_stock'], true)
            ? $request->query('stock')
            : null;

        $query = $request->query('q');
        $search = is_string($query) ? trim($query) : '';

        $stats = [
            'total_products' => Product::count(),
            'total_units' => (int) Product::sum('quantity'),
            'low_stock' => Product::where('quantity', '>', 0)->where('quantity', '<=', 5)->count(),
            'out_of_stock' => Product::where('quantity', '<=', 0)->count(),
        ];

        $products = Product::withTrashed()
            ->with(['category' => fn ($query) => $query->withTrashed()])
            ->when($stockFilter === 'in_stock', fn ($query) => $query->where('quantity', '>', 0))
            ->when($stockFilter === 'low_stock', fn ($query) => $query->where('quantity', '>', 0)->where('quantity', '<=', 5))
            ->when($stockFilter === 'out_of_stock', fn ($query) => $query->where('quantity', '<=', 0))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('product_name', 'like', "%{$search}%")
                ->orWhere('product_code', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Product $product): array => [
                'id' => $product->id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'product_slug' => $product->product_slug,
                'product_image' => asset('storage/'.$product->product_image),
                'category' => $product->category ? $product->category->category_name : '-',
                'sale_price' => $product->sale_price,
                'quantity' => $product->quantity,
                'created_at' => $product->created_at,
                'deleted_at' => $product->deleted_at,
            ]);

        return view('products.index', compact('products', 'stats', 'stockFilter', 'search'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $categories = $this->category->getCategories();

        return view('products.create', compact('categories'));
    }

    /**
     * Store a newly created product in storage.
     *
     * @return Response
     */
    public function store(ProductFormRequest $request)
    {
        $fields = $request->validated();
        $data = $this->product->storeProduct($fields);

        return redirect()->route('products.index')->with($data);
    }

    /**
     * Display the specified product.
     *
     * @param  string  $slug
     * @return Response
     */
    public function show($slug)
    {
        $data = $this->product->getProductBySlug($slug, true);

        return view('products.show', $data);
    }

    /**
     * Show the form for editing the specified product.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $data = $this->product->getProductById($id);
        $data['categories'] = $this->category->getCategories();

        return view('products.edit', $data);
    }

    /**
     * Update the specified product in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(ProductFormRequest $request, $id)
    {
        $fields = $request->validated();
        $data = $this->product->updateProduct($fields, $id);

        return redirect()->route('products.index')->with($data);
    }

    /**
     * Remove the specified product from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $data = $this->product->destroyProduct($id);

        return json_encode($data);
    }

    public function deleteOrRestore($id)
    {
        $data = $this->product->deleteOrRestore($id);

        return json_encode($data);
    }
}
