<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Gallery', [
            'images' => GalleryImage::orderBy('sort')->orderBy('id')->get()->map(fn (GalleryImage $image) => [
                'id' => $image->id, 'url' => $image->url(), 'caption' => $image->caption,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
            'caption' => ['nullable', 'string', 'max:150'],
        ]);

        GalleryImage::create([
            'path' => ImageStore::put($request->file('image'), 'gallery'),
            'caption' => $data['caption'] ?? null,
            'sort' => (int) GalleryImage::max('sort') + 1,
        ]);

        return back()->with('success', 'Photo added.');
    }

    public function destroy(GalleryImage $image): RedirectResponse
    {
        $image->delete();
        ImageStore::delete($image->path);

        return back()->with('success', 'Photo removed.');
    }
}
