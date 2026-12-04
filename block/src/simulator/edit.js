import { __ } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import {
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Placeholder,
	SelectControl,
	PanelBody,
	ExternalLink,
	Spinner,
	Button,
} from '@wordpress/components';

function buildEditUrl( id ) {
	const base = ( window.plgMqsBlock && window.plgMqsBlock.editUrlBase ) || '';
	return base ? `${ base }${ id }` : '#';
}

export default function Edit( { attributes, setAttributes } ) {
	const { id } = attributes;
	const [ questionSets, setQuestionSets ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		apiFetch( { path: '/plg-mqs/v1/question-sets' } )
			.then( ( data ) => setQuestionSets( Array.isArray( data ) ? data : [] ) )
			.catch( () => setError( __( 'Failed to fetch question sets.', 'plugear-conditional-recommendation-flow' ) ) );
	}, [] );

	const blockProps = useBlockProps();

	const selected = id && questionSets ? questionSets.find( ( q ) => q.id === id ) : null;

	const options = [
		{ value: 0, label: __( '— Select a question set —', 'plugear-conditional-recommendation-flow' ) },
		...( questionSets || [] ).map( ( q ) => ( {
			value: q.id,
			label: q.title || `#${ q.id }`,
		} ) ),
	];

	const renderInspector = () => (
		<InspectorControls>
			<PanelBody title={ __( 'Question set', 'plugear-conditional-recommendation-flow' ) }>
				<SelectControl
					label={ __( 'Question set to display', 'plugear-conditional-recommendation-flow' ) }
					value={ id || 0 }
					options={ options }
					onChange={ ( value ) =>
						setAttributes( { id: parseInt( value, 10 ) || 0 } )
					}
					__nextHasNoMarginBottom
				/>
				{ selected && (
					<p>
						<ExternalLink href={ buildEditUrl( selected.id ) }>
							{ __( 'Edit this question set', 'plugear-conditional-recommendation-flow' ) }
						</ExternalLink>
					</p>
				) }
			</PanelBody>
		</InspectorControls>
	);

	if ( error ) {
		return (
			<div { ...blockProps }>
				{ renderInspector() }
				<Placeholder
					icon="forms"
					label={ __( 'Recommendation Flow', 'plugear-conditional-recommendation-flow' ) }
					instructions={ error }
				/>
			</div>
		);
	}

	if ( questionSets === null ) {
		return (
			<div { ...blockProps }>
				<Placeholder
					icon="forms"
					label={ __( 'Recommendation Flow', 'plugear-conditional-recommendation-flow' ) }
				>
					<Spinner />
				</Placeholder>
			</div>
		);
	}

	if ( questionSets.length === 0 ) {
		return (
			<div { ...blockProps }>
				{ renderInspector() }
				<Placeholder
					icon="forms"
					label={ __( 'Recommendation Flow', 'plugear-conditional-recommendation-flow' ) }
					instructions={ __(
						'No question sets have been created yet. Please create a question set first.',
						'plugear-conditional-recommendation-flow'
					) }
				/>
			</div>
		);
	}

	if ( ! id ) {
		return (
			<div { ...blockProps }>
				{ renderInspector() }
				<Placeholder
					icon="forms"
					label={ __( 'Recommendation Flow', 'plugear-conditional-recommendation-flow' ) }
					instructions={ __(
						'Select the question set to place.',
						'plugear-conditional-recommendation-flow'
					) }
				>
					<SelectControl
						value={ 0 }
						options={ options }
						onChange={ ( value ) =>
							setAttributes( { id: parseInt( value, 10 ) || 0 } )
						}
						__nextHasNoMarginBottom
					/>
				</Placeholder>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			{ renderInspector() }
			<div className="mqs-block-preview">
				<div className="mqs-block-preview__label">
					{ __( 'Recommendation Flow', 'plugear-conditional-recommendation-flow' ) }
				</div>
				<div className="mqs-block-preview__title">
					{ selected ? selected.title : `#${ id }` }
				</div>
				<div className="mqs-block-preview__hint">
					{ __( 'The preview is shown on the front end.', 'plugear-conditional-recommendation-flow' ) }
				</div>
				<Button
					variant="secondary"
					onClick={ () => setAttributes( { id: 0 } ) }
				>
					{ __( 'Change question set', 'plugear-conditional-recommendation-flow' ) }
				</Button>
			</div>
		</div>
	);
}
