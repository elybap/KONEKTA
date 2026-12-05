<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAcademicResourceRequest;
use App\Models\AcademicResource;
use App\Notifications\SharedFileActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

class AcademicResourceController extends Controller
{
    public function index(Request $request)
    {
        $resources=AcademicResource::query()->with('user')->withCount('loves')->withExists(['loves'=>fn($q)=>$q->where('user_id',auth()->id())])->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('title','like',"%{$s}%")->orWhere('description','like',"%{$s}%")))->when($request->category,fn($q,$c)=>$q->where('category',$c))->latest()->paginate(12)->withQueryString();
        return view('pages.resources.index',compact('resources'));
    }

    public function store(StoreAcademicResourceRequest $request)
    {
        $file=$request->file('file');
        $path=$file->store('academic-resources','private');
        $resource=$request->user()->academicResources()->create(['title'=>$request->title,'description'=>$request->description,'category'=>$request->category,'file_path'=>$path,'original_file_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize()]);
        $this->createPresentationPreview($resource);
        return redirect()->route('resources.index')->with('success','Resource uploaded.');
    }

    public function presentationPreviewInline(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        $path = $resource->presentationPreviewPath();
        $disk = Storage::disk('private');
        if (!$path || !$disk->exists($path)) abort(404);

        $stream = $disk->readStream($path);
        $filename = pathinfo($resource->original_file_name, PATHINFO_FILENAME).'.pdf';

        return response()->stream(fn () => fpassthru($stream), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str_replace(['"','\\'],['',''],basename($filename)).'"',
            'Content-Security-Policy' => 'sandbox',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function previewInline(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        if (!Storage::disk('private')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Log::warning('Missing academic resource file for preview', ['resource_id'=>$resource->id]);
            return view('pages.previews.unavailable', ['title'=>$resource->title,'backUrl'=>route('resources.index')]);
        }
        $mime=$resource->mime_type;
        if (!in_array($mime,['application/pdf','image/png','image/jpeg'],true)) abort(404);
        $stream=Storage::disk('private')->readStream($resource->file_path);
        $headers=['Content-Type'=>$mime,'Content-Disposition'=>'inline; filename="'.str_replace(['"','\\'],['',''],basename($resource->original_file_name)).'"','X-Content-Type-Options'=>'nosniff'];
        if ($mime==='application/pdf') $headers['Content-Security-Policy']='sandbox';
        return response()->stream(fn()=>fpassthru($stream),200,$headers);
    }

    public function preview(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        $resource->load(['user', 'loves'])->loadCount('loves');
        $resource->setAttribute('loved_by_user', auth()->check() ? $resource->loves()->where('user_id',auth()->id())->exists() : false);
        if (!Storage::disk('private')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Log::warning('Missing academic resource file', ['resource_id'=>$resource->id]);
            return view('pages.previews.unavailable', ['title'=>$resource->title,'backUrl'=>route('resources.index')]);
        }

        // Notify the resource owner when someone else views it
        $this->notifyFileOwner($resource, 'viewed');

        $safe=['application/pdf','image/png','image/jpeg','text/plain'];
        $mime=$resource->mime_type;
        $extension = strtolower(pathinfo($resource->original_file_name ?? '', PATHINFO_EXTENSION));
        if (in_array($extension, ['ppt','pptx'], true)) {
            $previewPath = $resource->presentationPreviewPath();
            if ($previewPath && Storage::disk('private')->exists($previewPath)) {
                return view('pages.previews.file', [
                    'kind' => 'pdf', 'resource' => $resource, 'title' => $resource->title,
                    'downloadRoute' => 'resources.download',
                    'previewUrl' => route('resources.presentation-preview.inline', $resource).'#view=FitH&toolbar=1&navpanes=0',
                ]);
            }

            $previewMessage = $this->sofficePath()
                ? 'A PDF preview could not be generated for this presentation on upload. Download the original file to view it.'
                : 'Slide previews are unavailable because LibreOffice is not installed on this server. Download the original presentation to view it.';

            return view('pages.previews.file', [
                'kind' => 'unsupported', 'resource' => $resource, 'title' => $resource->title,
                'downloadRoute' => 'resources.download', 'previewMessage' => $previewMessage,
            ]);
        }
        if (!in_array($mime,$safe,true)) return view('pages.previews.file', ['kind'=>'unsupported','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download']);
        if ($mime==='text/plain') return view('pages.previews.file', ['kind'=>'text','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download','content'=>Storage::disk('private')->get($resource->file_path)]);
        if ($mime==='image/png'||$mime==='image/jpeg') return view('pages.previews.file', ['kind'=>'image','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download','previewUrl'=>route('resources.preview.inline',$resource)]);
        if ($mime==='application/pdf') return view('pages.previews.file', ['kind'=>'pdf','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download','previewUrl'=>route('resources.preview.inline',$resource).'#view=FitH&toolbar=1&navpanes=0']);
        $filename=$resource->original_file_name;
        $stream=Storage::disk('private')->readStream($resource->file_path);
        $headers=['Content-Type'=>$mime,'Content-Disposition'=>'inline; filename="'.str_replace(['"','\\'],['',''],basename($filename)).'"','X-Content-Type-Options'=>'nosniff'];
        if ($mime==='application/pdf') $headers['Content-Security-Policy']='sandbox';
        return response()->stream(fn()=>fpassthru($stream),200,$headers);
    }

    public function download(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        if (!Storage::disk('private')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Log::warning('Missing academic resource file for download', ['resource_id'=>$resource->id]);
            return view('pages.previews.unavailable', ['title'=>$resource->title,'backUrl'=>route('resources.index')]);
        }

        // Notify the resource owner when someone else downloads it
        $this->notifyFileOwner($resource, 'downloaded');

        return Storage::disk('private')->download($resource->file_path,$resource->original_file_name,['X-Content-Type-Options'=>'nosniff']);
    }

    public function destroy(AcademicResource $resource)
    {
        Gate::authorize('delete',$resource); Storage::disk('private')->delete($resource->file_path); $resource->delete();
        return back()->with('success','Resource deleted.');
    }

    private function notifyFileOwner(AcademicResource $resource, string $action): void
    {
        $actor = auth()->user();
        if (! $actor) {
            return;
        }

        $owner = $resource->user;
        if (! $owner || $owner->id === $actor->id) {
            return; // Never notify the actor about their own file
        }

        try {
            // Throttle: skip if an identical unread notification from this actor
            // for this resource was sent in the last 24 hours.
            $recentlySent = $owner->notifications()
                ->whereNull('read_at')
                ->where('type', SharedFileActivityNotification::class)
                ->whereJsonContains('data->actor_id', $actor->id)
                ->whereJsonContains('data->resource_id', $resource->id)
                ->whereJsonContains('data->action', $action)
                ->where('created_at', '>=', now()->subDay())
                ->exists();

            if (! $recentlySent) {
                $owner->notify(new SharedFileActivityNotification($actor, $resource, $action));
            }
        } catch (\Throwable $e) {
            Log::warning('File activity notification failed.', [
                'owner_id'    => $owner->id,
                'actor_id'    => $actor->id,
                'resource_id' => $resource->id,
                'action'      => $action,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    private function createPresentationPreview(AcademicResource $resource): void
    {
        $previewPath = $resource->presentationPreviewPath();
        if (!$previewPath) return;

        $soffice = $this->sofficePath();
        $disk = Storage::disk('private');
        if (!$soffice || config('filesystems.disks.private.driver') !== 'local') return;

        $disk->makeDirectory('presentation-previews');
        $outputDirectory = $disk->path('presentation-previews');
        $source = $disk->path($resource->file_path);

        try {
            $process = new Process([$soffice, '--headless', '--convert-to', 'pdf', '--outdir', $outputDirectory, $source]);
            $process->setTimeout(90);
            $process->run();

            if (!$process->isSuccessful() || !$disk->exists($previewPath) || $disk->size($previewPath) < 1) {
                $disk->delete($previewPath);
                Log::warning('LibreOffice failed to create a presentation preview', [
                    'resource_id' => $resource->id,
                    'error' => trim($process->getErrorOutput()),
                ]);
            }
        } catch (Throwable $exception) {
            $disk->delete($previewPath);
            Log::warning('Presentation preview conversion failed', [
                'resource_id' => $resource->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function sofficePath(): ?string
    {
        $finder = new ExecutableFinder();

        return $finder->find('soffice') ?: $finder->find('libreoffice');
    }
}
