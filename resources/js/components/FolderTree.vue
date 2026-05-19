<script setup lang="ts">
    import { Link } from '@inertiajs/vue3';
    import { computed } from 'vue';

    type FolderNode = {
        id: number;
        name: string;
        parent_id: number | null;
        is_root: boolean;
    };

    const props = defineProps<{ nodes: FolderNode[] }>();

    type TreeNode = FolderNode & { children: TreeNode[] };

    const tree = computed<TreeNode[]>(() => {
        const byId = new Map<number, TreeNode>();
        props.nodes.forEach((n) => byId.set(n.id, { ...n, children: [] }));
        const roots: TreeNode[] = [];
        byId.forEach((node) => {
            if (node.parent_id !== null && byId.has(node.parent_id)) {
                byId.get(node.parent_id)!.children.push(node);
            } else {
                roots.push(node);
            }
        });
        return roots;
    });
</script>

<template>
    <nav class="text-sm">
        <ul>
            <li v-for="node in tree" :key="node.id">
                <TreeBranch :node="node" />
            </li>
        </ul>
    </nav>
</template>

<script lang="ts">
    import { defineComponent, h, type PropType } from 'vue';
    import { Link as InertiaLink } from '@inertiajs/vue3';

    type TreeNode = {
        id: number;
        name: string;
        parent_id: number | null;
        is_root: boolean;
        children: TreeNode[];
    };

    const TreeBranch = defineComponent({
        name: 'TreeBranch',
        props: {
            node: { type: Object as PropType<TreeNode>, required: true },
        },
        setup(props) {
            return () =>
                h('div', { class: 'py-0.5' }, [
                    h(
                        InertiaLink,
                        {
                            href: props.node.is_root ? '/' : `/folders/${props.node.id}`,
                            class: 'hover:underline',
                        },
                        () => (props.node.is_root ? '/' : props.node.name),
                    ),
                    props.node.children.length
                        ? h(
                              'ul',
                              { class: 'pl-4 border-l border-slate-200 ml-2' },
                              props.node.children.map((child) =>
                                  h('li', { key: child.id }, [h(TreeBranch, { node: child })]),
                              ),
                          )
                        : null,
                ]);
        },
    });

    export { TreeBranch };
</script>
