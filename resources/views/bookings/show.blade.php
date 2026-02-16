<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Booking Details') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">User Details</h3>
                            <dl class="mt-2 divide-y divide-gray-200 dark:divide-gray-700">
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Name</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ $booking->user->name ?? 'N/A' }}</dd>
                                </div>
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Email</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ $booking->user->email ?? 'N/A' }}</dd>
                                </div>
                            </dl>
                        </div>
                        
                         <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Course Details</h3>
                            <dl class="mt-2 divide-y divide-gray-200 dark:divide-gray-700">
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Course Name</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ $booking->course->name ?? 'N/A' }}</dd>
                                </div>
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Price</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ $booking->course->price }}</dd>
                                </div>
                            </dl>
                        </div>

                         <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Booking Status</h3>
                            <dl class="mt-2 divide-y divide-gray-200 dark:divide-gray-700">
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Date</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ $booking->booking_date }}</dd>
                                </div>
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Payment Status</dt>
                                     <dd>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $booking->payment_status === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($booking->payment_status) }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Course Status</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ ucfirst(str_replace('_', ' ', $booking->course_status)) }}</dd>
                                </div>
                                <div class="py-3 flex justify-between text-sm font-medium border-b border-gray-200 dark:border-gray-700">
                                    <dt class="text-gray-500 dark:text-gray-400">Progress</dt>
                                    <dd class="text-gray-900 dark:text-gray-100">{{ $booking->progress }}%</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <a href="{{ route('bookings.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-300 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-25 transition ease-in-out duration-150">
                            Back
                        </a>
                        <a href="{{ route('bookings.edit', $booking) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 active:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                            Edit
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
