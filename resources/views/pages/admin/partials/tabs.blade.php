<div class="admin-tabs-shell">
    <nav class="admin-tabs" aria-label="Admin sections">
        <a class="admin-tab {{ request()->routeIs('admin.dashboard')?'is-active':'' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Overview</a>
        <a class="admin-tab {{ request()->routeIs('admin.users.*')?'is-active':'' }}" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>Users</a>
        <a class="admin-tab {{ request()->routeIs('admin.help-requests.*')?'is-active':'' }}" href="{{ route('admin.help-requests.index') }}" @if(request()->routeIs('admin.help-requests.*')) aria-current="page" @endif>Requests</a>
        <a class="admin-tab {{ request()->routeIs('admin.responses.*')?'is-active':'' }}" href="{{ route('admin.responses.index') }}" @if(request()->routeIs('admin.responses.*')) aria-current="page" @endif>Responses</a>
        <a class="admin-tab {{ request()->routeIs('admin.resources.*')?'is-active':'' }}" href="{{ route('admin.resources.index') }}" @if(request()->routeIs('admin.resources.*')) aria-current="page" @endif>Resources</a>
        <a class="admin-tab {{ request()->routeIs('admin.appreciations.*')?'is-active':'' }}" href="{{ route('admin.appreciations.index') }}" @if(request()->routeIs('admin.appreciations.*')) aria-current="page" @endif>Appreciations</a>
        <a class="admin-tab {{ request()->routeIs('admin.feedback.*')?'is-active':'' }}" href="{{ route('admin.feedback.index') }}" @if(request()->routeIs('admin.feedback.*')) aria-current="page" @endif>Feedback</a>
    </nav>
    <a class="button button-soft button-small admin-back-site" href="{{ route('home') }}">Back to site</a>
</div>
