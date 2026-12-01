/**
 * Status, target-type and search filters.
 */
import { SearchControl, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * @param {Object}   props
 * @param {Object}   props.filters  Current filters.
 * @param {Function} props.onChange Receives a partial filters object.
 */
export default function Filters( { filters, onChange } ) {
	return (
		<div className="tehano-filters" role="search">
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Status', 'template-handover-notes' ) }
				value={ filters.status }
				options={ [
					{
						value: '',
						label: __( 'All statuses', 'template-handover-notes' ),
					},
					{
						value: 'open',
						label: __( 'Open', 'template-handover-notes' ),
					},
					{
						value: 'resolved',
						label: __( 'Resolved', 'template-handover-notes' ),
					},
				] }
				onChange={ ( status ) => onChange( { status } ) }
			/>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Target type', 'template-handover-notes' ) }
				value={ filters.target_type }
				options={ [
					{
						value: '',
						label: __( 'All targets', 'template-handover-notes' ),
					},
					{
						value: 'wp_template',
						label: __( 'Templates', 'template-handover-notes' ),
					},
					{
						value: 'wp_template_part',
						label: __(
							'Template parts',
							'template-handover-notes'
						),
					},
				] }
				onChange={ ( targetType ) =>
					onChange( { target_type: targetType } )
				}
			/>
			<SearchControl
				__nextHasNoMarginBottom
				label={ __( 'Search notes', 'template-handover-notes' ) }
				value={ filters.search }
				onChange={ ( search ) => onChange( { search } ) }
			/>
		</div>
	);
}
