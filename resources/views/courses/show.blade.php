<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Course Builder') }}: {{ $course->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-medium mb-4">Add New Module</h3>
                    <form action="{{ route('courses.modules.store', $course) }}" method="POST" class="flex gap-4">
                        @csrf
                        <input type="text" name="title" placeholder="Module Title" required class="flex-1 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <input type="number" name="sort_order" placeholder="Order" value="0" class="w-24 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700 transition">Add Module</button>
                    </form>
                </div>
            </div>

            <div class="space-y-6">
                @foreach($course->modules as $module)
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-gray-50 dark:bg-gray-900">
                            <div>
                                <h4 class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $module->title }}</h4>
                                <span class="text-xs text-gray-500">Order: {{ $module->sort_order }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <form action="{{ route('modules.destroy', $module) }}" method="POST" onsubmit="return confirm('Delete this module and all its sessions?');">
                                    @csrf @method('DELETE')
                                    <button class="text-red-500 hover:text-red-700 text-sm">Delete Module</button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="p-6 bg-white dark:bg-gray-800">
                            <h5 class="text-sm font-semibold mb-4 uppercase text-gray-500 tracking-wider">Sessions</h5>
                            
                            @if($module->sessions->count() > 0)
                                <ul class="space-y-3 mb-6">
                                    @foreach($module->sessions as $session)
                                        <li class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded border border-gray-200 dark:border-gray-600">
                                            <div>
                                                <div class="font-medium text-gray-800 dark:text-gray-200">{{ $session->title }}</div>
                                                <div class="text-xs text-gray-500">{{ $session->mime_type }}</div>
                                            </div>
                                            <div class="flex gap-3">
                                                <form action="{{ route('sessions.destroy', $session) }}" method="POST" onsubmit="return confirm('Delete this session?');">
                                                    @csrf @method('DELETE')
                                                    <button class="text-red-500 hover:text-red-700 text-xs">Delete</button>
                                                </form>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-gray-400 italic mb-6">No sessions yet.</p>
                            @endif

                            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <h5 class="text-sm font-medium mb-3">Add Session to "{{ $module->title }}"</h5>
                                <form action="{{ route('courses.sessions.store', $course) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="module_id" value="{{ $module->id }}">
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <input type="text" name="title" placeholder="Session Title" required class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm w-full">
                                        <input type="file" name="file_path" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-gray-700 dark:file:text-gray-300">
                                    </div>
                                    <textarea name="description" placeholder="Description (Optional)" rows="2" class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm"></textarea>
                                    
                                    <div class="text-right">
                                        <button type="submit" class="text-xs bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 px-3 py-1.5 rounded hover:opacity-90 transition">Add Session</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
