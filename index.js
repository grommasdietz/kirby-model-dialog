{let e=(e,t)=>JSON.stringify(e??null)===JSON.stringify(t??null);window.panel.plugin(`grommasdietz/model-dialog`,{components:{"k-page-edit-dialog":{extends:`k-form-dialog`,provide(){return{modelDialog:this}},props:{buttons:{type:Array,default:()=>[]},expand:{type:Boolean,default:!0},link:String,title:String},emits:[`cancel`,`expand`,`input`,`submit`],data(){return{initial:{...this.value}}},computed:{api(){return this.link}},mounted(){this.$events.on(`model.update`,this.onModelUpdate)},unmounted(){this.$events.off(`model.update`,this.onModelUpdate)},template:`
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
				`,methods:{async onExpand(){let{dialog:e}=this.$panel,t=this.submitButton&&this.typed(this.value).length>0;try{t&&await this.$api.post(`${this.link}/changes/save`,this.value)}catch(e){return this.$panel.notification.error(e)}e.hasEventListener(`expand`)?this.$emit(`expand`):(e.close(),this.$go(this.link)),t&&this.$events.emit(`model.update`,{path:this.link})},async onModelUpdate({path:e}={}){let{dialog:t}=this.$panel;if(e!==this.link||t.isOpen===!1)return;let{props:n}=t;try{await t.refresh()}catch(e){return this.$panel.error(e)}if(t.props!==n&&t.props.link===this.link){let e=this.typed(n.value);this.initial={...t.props.value},t.input({...t.props.value,...Object.fromEntries(e)})}},typed(t){return Object.entries(t).filter(([t,n])=>e(n,this.initial[t])===!1)}}}}})}