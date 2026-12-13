<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DirectChatController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\MyPostsController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('pages.home');
})->name('home');

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');

Route::post('/language', [LanguageController::class, 'switch'])->name('language.switch')->middleware('throttle:30,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/items', [ItemController::class, 'index'])->name('items.index');

Route::get('/account-disabled', function () {
    return view('errors.account-disabled');
})->name('account.disabled');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/my-posts', [MyPostsController::class, 'index'])->name('my-posts');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update')->middleware('throttle:20,1');

    Route::get('/group-chat', [ChatController::class, 'show'])->name('chat.group');
    Route::get('/group-chat/token', [ChatController::class, 'token'])->name('chat.token')->middleware('throttle:60,1');
    Route::post('/group-chat/messages', [ChatController::class, 'store'])->name('chat.messages.store')->middleware('throttle:30,1');

    Route::get('/direct-chat/{claim?}', [DirectChatController::class, 'show'])->name('chat.direct');
    Route::post('/direct-chat/{claim}/messages', [DirectChatController::class, 'store'])->name('chat.direct.store')->middleware('throttle:30,1');

    Route::get('/items/create-lost', [ItemController::class, 'createLost'])->name('items.create.lost');
    Route::post('/items/lost', [ItemController::class, 'store'])->name('items.store.lost')->defaults('type', 'lost')->middleware('throttle:10,1');

    Route::get('/items/create-found', [ItemController::class, 'createFound'])->name('items.create.found');
    Route::post('/items/found', [ItemController::class, 'store'])->name('items.store.found')->defaults('type', 'found')->middleware('throttle:10,1');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update')->middleware('throttle:10,1');

    Route::post('/items/{item}/claim', [ClaimController::class, 'store'])->name('claims.store')->middleware('throttle:10,1');
    Route::post('/items/{item}/report', [ReportController::class, 'store'])->name('reports.store')->middleware('throttle:10,1');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy')->middleware('throttle:20,1');
    Route::patch('/claims/{claim}/approve', [ClaimController::class, 'approve'])->name('claims.approve')->middleware('throttle:20,1');
    Route::patch('/claims/{claim}/reject', [ClaimController::class, 'reject'])->name('claims.reject')->middleware('throttle:20,1');
    Route::delete('/claims/{claim}', [ClaimController::class, 'withdraw'])->name('claims.withdraw')->middleware('throttle:20,1');
    Route::get('/my-claims', [ClaimController::class, 'mine'])->name('claims.mine');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open')->middleware('throttle:60,1');
});

Route::middleware(['auth', 'active', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('admin.users.toggle-status')->middleware('throttle:30,1');

    Route::get('/admin/posts', [PostController::class, 'index'])->name('admin.posts.index');
    Route::patch('/admin/posts/{item}/approve', [PostController::class, 'approve'])->name('admin.posts.approve')->middleware('throttle:60,1');
    Route::patch('/admin/posts/{item}/reject', [PostController::class, 'reject'])->name('admin.posts.reject')->middleware('throttle:60,1');
});

Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
