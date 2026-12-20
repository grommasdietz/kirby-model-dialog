import "./index.css";

/**
 * Edits the fields of a page in a dialog, at the path `pages/{id}/edit`:
 * `$panel.dialog.open("pages/notes/edit")`
 *
 * It is Kirby's form dialog with the title of the page, the buttons of
 * fields such as its state and a button to open the whole page. The
 * listener `expand` decides where it opens, see kirby-blueprint-open. Without one,
 * the button leads to the page view. `expand=false` in the query hides it.
 */
(() => {
	const same = (a, b) => JSON.stringify(a ?? null) === JSON.stringify(b ?? null);

	window.panel.plugin("grommasdietz/model-dialog", {
		components: {
			"k-page-edit-dialog": {
				extends: "k-form-dialog",
				provide() {
					return {
						// for buttons that save on their own, see kirby-field-state
						modelDialog: this
					};
				},
				props: {
					buttons: {
						type: Array,
						default: () => []
					},
					expand: {
						type: Boolean,
						default: true
					},
					link: String,
					title: String
				},
				emits: ["cancel", "expand", "input", "submit"],
				data() {
					return {
						// the values without what was typed
						initial: { ...this.value }
					};
				},
				computed: {
					api() {
						return this.link;
					}
				},
				mounted() {
					this.$events.on("model.update", this.onModelUpdate);
				},
				unmounted() {
					this.$events.off("model.update", this.onModelUpdate);
				},
				template: `
					<k-dialog
						ref="dialog"
						:cancel-button="cancelButton"
						:size="size"
						:submit-button="submitButton"
						:visible="visible"
						class="k-page-edit-dialog"
						@cancel="$emit('cancel')"
						@submit="$emit('submit', value)"
					>
						<header class="k-model-picker-dialog-header">
							<k-headline>{{ title }}</k-headline>
							<k-view-buttons v-if="buttons.length || expand" :buttons="buttons">
								<template #after>
									<k-button
										v-if="expand"
										:text="$t('open')"
										icon="open"
										size="sm"
										variant="filled"
										@click="onExpand"
									/>
								</template>
							</k-view-buttons>
						</header>
						<k-dialog-text v-if="text" :text="text" />
						<k-dialog-fields
							:fields="fields"
							:value="value"
							@input="$emit('input', $event)"
							@submit="$emit('submit', value)"
						/>
					</k-dialog>
				`,
				methods: {
					/**
					 * Leaves the dialog for the whole page. What was typed
					 * goes along as unsaved changes of the page.
					 */
					async onExpand() {
						const { dialog } = this.$panel;
						const hasTyped = this.submitButton && this.typed(this.value).length > 0;

						try {
							if (hasTyped) {
								await this.$api.post(`${this.link}/changes/save`, this.value);
							}
						} catch (error) {
							return this.$panel.notification.error(error);
						}

						if (dialog.hasEventListener("expand")) {
							this.$emit("expand");
						} else {
							dialog.close();
							this.$go(this.link);
						}

						if (hasTyped) {
							this.$events.emit("model.update", { path: this.link });
						}
					},
					/**
					 * A button in the header has saved its field. Other fields
					 * and buttons can depend on it, so the dialog loads them
					 * again and keeps what was typed.
					 */
					async onModelUpdate({ path } = {}) {
						const { dialog } = this.$panel;

						if (path !== this.link || dialog.isOpen === false) {
							return;
						}

						// takes the input until new props replace it
						const { props } = dialog;

						try {
							await dialog.refresh();
						} catch (error) {
							return this.$panel.error(error);
						}

						if (dialog.props !== props && dialog.props.link === this.link) {
							const typed = this.typed(props.value);

							this.initial = { ...dialog.props.value };
							dialog.input({ ...dialog.props.value, ...Object.fromEntries(typed) });
						}
					},
					/**
					 * Names and values of the fields that differ from the page
					 */
					typed(values) {
						return Object.entries(values).filter(
							([name, value]) => same(value, this.initial[name]) === false
						);
					}
				}
			}
		}
	});
})();
