<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;

class DashboardController extends Controller
{
    /* Route : GET /dashboard — nom : dashboard.index 
    public function index()
    {
        return view('dashboard.index');
    }

    /* Route : GET /dashboard/articles — nom : dashboard.articles 
    public function articles()
    {
        return view('dashboard.articles');
    }

    /* Route : GET /dashboard/categories — nom : dashboard.categories 
    public function categories()
    {
        return view('dashboard.categories');
    }

    /* Route : GET /dashboard/utilisateurs — nom : dashboard.users 
    public function users()
    {
        return view('dashboard.users');
    }

    /* Route : GET /dashboard/commentaires — nom : dashboard.comments 
    public function comments()
    {
        return view('dashboard.comments');
    }

    /* Route : GET /dashboard/reglages — nom : dashboard.settings 
    public function settings()
    {
        return view('dashboard.settings');
    }
    */
   public function index()
{
    $stats = [
        'posts' => Post::count(),
        'comments' => Comment::count(),
        'users' => User::count(),
        'categories' => Category::count(),
    ];

    $articles = Post::orderByDesc('id')
        ->limit(7)
        ->get();

    return view(
        'dashboard.index',
        compact('stats', 'articles')
    );
}
public function articles()
{
    $articles = Post::with([
        'category',
        'user'
    ])
    ->orderByDesc('id')
    ->limit(10)
    ->get();

    return view(
        'dashboard.articles',
        compact('articles')
    );
}
public function categories()
{
    $categories = Category::all();

    return view(
        'dashboard.categories',
        compact('categories')
    );
}
public function comments()
{
    $comments = Comment::with([
        'post',
        'user'
    ])->get();

    return view(
        'dashboard.comments',
        compact('comments')
    );
}
public function users()
{
    $users = User::all();

    return view(
        'dashboard.users',
        compact('users')
    );
} 
}
