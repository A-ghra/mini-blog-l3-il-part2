<?php
namespace App\Http\ControllersHttp;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
class MainController extends Controller
{
public function index()
{
    $articles = Post::orderByDesc('id')->limit(3)->get();

    $categories = Category::limit(5)->get();

    $stats = [
        'posts' => Post::count(),
        'categories' => Category::count(),
        'comments' => Comment::count(),
    ];

    
{
    $articles = Post::limit(3)->orderByDesc('id')->get();
    $categories = Category::limit(5)->get();

    $stats = [
        'posts' => Post::count(),
        'categories' => Category::count(),
        'comments' => Comment::count(),
    ];

    return view('public.index', compact('articles', 'categories', 'stats'));
}
    
}
public function articles()
{
    $articles = Post::with('category')
        ->orderByDesc('id')
        ->limit(10)
        ->get();

    $categories = Category::all();

    $totalPosts = Post::count();
    $totalCategories = Category::count();

    return view(
        'public.articles',
        compact(
            'articles',
            'categories',
            'totalPosts',
            'totalCategories'
        )
    );
}
public function categories()
{
    $categories = Category::withCount('posts')->get();

    return view(
        'public.categories',
        compact('categories')
    );
}
public function about()
{
    $users = User::all();

    $stats = [
        'posts' => Post::count(),
        'categories' => Category::count(),
        'comments' => Comment::count(),
        'users' => User::count(),
    ];

    return view(
        'public.about',
        compact('users', 'stats')
    );
}

}