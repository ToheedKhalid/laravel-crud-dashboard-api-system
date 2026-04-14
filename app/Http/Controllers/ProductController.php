<?php

namespace App\Http\Controllers;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::orderBy('created_at', 'desc')->get();
        return view('products.index', ['products' => $products]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('products.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'sku' => 'required|unique:products,sku',
            'price' => 'required|numeric',
            'status' => 'required',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);
        if ($validator->fails()) {
            return redirect()->route('products.create')
                ->withErrors($validator)
                ->withInput();
        }


        //first import product model model name Capital
        $product = new Product();
        $product->name = $request->name;
        $product->sku = $request->sku;
        $product->price = $request->price;
        $product->status = $request->status;

        // ✅ Image Upload Logic
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');//public=disk
            //store() method uploaded file ko storage folder me save karta hai aur uska path return karta hai, phir us path ko database column me store kar diya jata hai.
            $product->image = $path; // save path in database
        }
        $product->save();
        return redirect()->route('products.index')->with('success', 'Product created Successfully!');

    }

    /**
     * Display the specified resource.
     */
    public function show(product $product)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $product = Product::findOrFail($id);
        return view('products.edit', ['product' => $product]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        // Validation
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            //current product id ko ignore kiya jata hai taake update ke waqt same value error na de.
            'sku' => 'required|unique:products,sku,' . $product->id,
            'price' => 'required|numeric',
            'status' => 'required',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Update product
        $product->name = $request->name;
        $product->sku = $request->sku;
        $product->price = $request->price;
        $product->status = $request->status;

        // ✅ Image Upload Logic
        if ($request->hasFile('image')) {
            // Optional: delete old image
            // Storage::disk('public')->delete($product->image);

            $path = $request->file('image')->store('products', 'public');
            $product->image = $path; // save path in database
        }

        $product->save();

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        // ✅ Optional: Delete product image from storage
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        // Delete the product
        $product->delete();

        // Redirect to index with success message
        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }
}
