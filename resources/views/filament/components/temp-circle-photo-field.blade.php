<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <x-id-card-circle-cropper
        :state-path="$getStatePath()"
        :base-photo-url="$basePhotoUrl ?? null"
    />
</x-dynamic-component>
