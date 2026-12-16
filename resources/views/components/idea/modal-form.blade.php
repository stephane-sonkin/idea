@props(['idea' => new App\Models\Idea()])
<x-modal name="{{ $idea->exists ? 'edit-idea' : 'create-idea' }}" title="{{ $idea->exists ? 'Edit Idea' : 'New Idea' }}">
            <form
                x-data="{
                    status: @js(old('status', $idea->status->value)),
                    newLink: '',
                    links: @js(old('links', $idea->links ?? [])),
                    newStep: '',
                    steps: @js(old('steps', $idea->steps->map->only(['id', 'description', 'completed']))),
                }"
                method="POST"
                action="{{ $idea->exists ? route('idea.update', $idea) : route('idea.store')}}"
                enctype="multipart/form-data">

                @csrf

                @if ($idea->exists)
                    @method('PATCH')
                @endif

                <div class="space-y-6">
                    <x-form.field
                        label="Title"
                        name="title"
                        placeholder="Enter an idea for your title"
                        autofocus
                        required
                        :value="$idea->title"
                    />

                    <div class="space-y-2">
                        <label for="status" class="label">Status</label>

                        <div class="flex gap-x-3">
                            @foreach (App\IdeaStatus::cases() as $status)
                                <button
                                    type="button"
                                    @click="status = @js($status->value)"
                                    class="btn flex-1 h-10"
                                    :class="status === @js($status->value) ? '' : 'btn-outlined'"
                                >
                                    {{ $status->label() }}
                                </button>
                            @endforeach

                            <input type="hidden" name="status" :value="status">
                        </div>

                        <x-form.error name="status" />
                    </div>

                    <x-form.field
                        label="Description"
                        name="description"
                        type="textarea"
                        placeholder="Describe your idea"
                        :value="$idea->description"
                    />

                    <div class="space-y-2">
                        <label for="image" class="label">Featured images</label>

                        @if ($idea->image_path)
                            <div class="space-y-2">
                                <img src="{{ asset('storage/' . $idea->image_path) }}" alt="" 
                                class="w-full h-auto object-cover rounded-lg">

                                <button class="btn btn-outlined h-10 w-full" form="delete-image-form">Remove Image</button>
                            </div>
                        @endif

                        <input type="file" name="image" accept="image/*">
                        <x-form.error name="image" />
                    </div>

                    <fieldset class="space-y-3">
                        <legend class="label">Actionable steps</legend>

                        <template x-for="(step, index) in steps" :key="index">
                            <div class="flex gap-x-2 items-center">
                                <input :name="`steps[${index}][description]`" x-model="step.description" class="input" readonly>
                                <input type="hidden" :name="`steps[${index}][completed]`" :value="step.completed ? '1' : '0'">

                                <button
                                    type="button"
                                    @click="steps.splice(index, 1)"
                                    aria-label="Remove steps"
                                    class="text-muted-foreground"
                                >
                                    <x-icons.close class="size-5" />
                                </button>
                            </div>
                        </template>

                        <div class="flex gap-x-2 items-center">
                            <input
                                x-model="newStep"
                                id="new-step"
                                placeholder="What needs to be done?"
                                spellcheck="false"
                                class="input flex-1"
                                data-test="new-step"
                            >

                            <button
                                type="button"
                                @click="
                                    steps.push({description: newStep.trim(), completed: false}); 
                                    newStep = ''"
                                :disabled="newStep.trim().length === 0"
                                aria-label="Add step"
                                data-test="submit-new-step-button"
                                class="form-muted-icon"
                            >
                                <x-icons.close class="size-5 rotate-45" />
                            </button>
                        </div>
                    </fieldset>

                    <fieldset class="space-y-3">
                        <legend class="label">Links</legend>

                        <template x-for="(link, index) in links" :key="link">
                            <div class="flex gap-x-2 items-center">
                                <input type="url" name="links[]" x-model="links[index]" class="input flex-1">

                                <button
                                    type="button"
                                    @click="links.splice(index, 1)"
                                    aria-label="Remove link"
                                    class="text-muted-foreground"
                                >
                                    <x-icons.close class="size-5" />
                                </button>
                            </div>
                        </template>

                        <div class="flex gap-x-2 items-center">
                            <input
                                type="url"
                                x-model="newLink"
                                @keydown.enter.prevent="if (newLink.trim()) { links.push(newLink.trim()); newLink = '' }"
                                placeholder="https://example.com"
                                spellcheck="false"
                                aria-label="New link"
                                class="input flex-1"
                                data-test="new-link"
                            >

                            <button
                                type="button"
                                @click="links.push(newLink.trim()); newLink = ''"
                                :disabled="newLink.trim().length === 0"
                                aria-label="Add link"
                                class="form-muted-icon"
                                data-test="submit-new-link-button"
                            >
                                <x-icons.close class="size-5 rotate-45" />
                            </button>
                        </div>

                        <x-form.error name="links" />
                        <x-form.error name="links.*" />
                    </fieldset>

                    <div class="flex justify-end gap-x-5">
                        <button type="button" @click="$dispatch('close-modal')">Cancel</button>
                        <button type="submit" class="btn">{{ $idea->exists ? 'Update' : 'Create' }}</button>
                    </div>
                </div>
            </form>
            @if ($idea->image_path)
                <form method="POST" id="delete-image-form" action="{{ route('idea.image.destroy', $idea) }}" >
                    @csrf
                    @method('DELETE')
                </form>  
            @endif
        </x-modal>