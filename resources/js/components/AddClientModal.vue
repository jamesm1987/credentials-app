<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Client = {
    id: number;
    name: string;
    credentials_count?: number;
    created_at?: string;
};

const props = withDefaults(
    defineProps<{
        open?: boolean;
    }>(),
    {
        open: undefined,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'created', client: Client): void;
}>();

const uncontrolledOpen = ref(false);
const isOpen = computed<boolean>({
    get: () => props.open ?? uncontrolledOpen.value,
    set: (value) => {
        uncontrolledOpen.value = value;
        emit('update:open', value);
        if (!value) resetForm();
    },
});

const name = ref('');
const nameError = ref<string | null>(null);
const generalError = ref<string | null>(null);
const isCreating = ref(false);

const resetForm = (): void => {
    name.value = '';
    nameError.value = null;
    generalError.value = null;
};

const createClient = async (): Promise<void> => {
    if (isCreating.value) return;

    isCreating.value = true;
    nameError.value = null;
    generalError.value = null;

    try {
        const response = await fetch('/api/v1/clients', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ name: name.value }),
        });

        if (response.status === 422) {
            const json = (await response.json()) as {
                errors?: Record<string, string[]>;
                message?: string;
            };

            nameError.value = json.errors?.name?.[0] ?? null;
            generalError.value = json.message ?? 'Please check the form for errors';
            return;
        }

        if (!response.ok) {
            throw new Error(`Request failed: ${response.status}`);
        }

        const json = (await response.json()) as { data?: Client } | Client;
        const client = 'data' in json ? json.data : json;

        if (client && typeof client.id === 'number') {
            emit('created', client);
        }

        isOpen.value = false;
    } catch {
        generalError.value = 'Failed to create client';
    } finally {
        isCreating.value = false;
    }
};
</script>

<template>
    <Dialog :open="isOpen" @update:open="(value) => (isOpen = value)">
        <DialogTrigger as-child>
            <slot name="trigger" />
        </DialogTrigger>

        <DialogContent>
            <form class="space-y-6" @submit.prevent="createClient">
                <DialogHeader class="space-y-2">
                    <DialogTitle>Add client</DialogTitle>
                    <DialogDescription>
                        Create a new client to organize credentials.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="client-name">Client name</Label>
                    <Input
                        id="client-name"
                        v-model="name"
                        name="name"
                        placeholder="Acme Ltd"
                        :aria-invalid="nameError ? 'true' : 'false'"
                    />
                    <InputError :message="nameError" />
                </div>

                <p v-if="generalError" class="text-sm text-destructive">
                    {{ generalError }}
                </p>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="isCreating"
                        >
                            Cancel
                        </Button>
                    </DialogClose>

                    <Button type="submit" :disabled="isCreating">
                        {{ isCreating ? 'Creating…' : 'Create client' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>

