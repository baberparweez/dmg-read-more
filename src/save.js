import { __ } from "@wordpress/i18n";
import { useBlockProps } from "@wordpress/block-editor";

const Save = ({ attributes }) => {
	const { selectedPostTitle, selectedPostPermalink } = attributes;

	const blockProps = useBlockProps.save({
		className: "dmg-read-more",
	});

	if (!selectedPostTitle || !selectedPostPermalink) {
		return <p {...blockProps} />;
	}

	return (
		<p {...blockProps}>
			{__("Read More", "dmg-read-more")}
			{": "}
			<a href={selectedPostPermalink}>{selectedPostTitle}</a>
		</p>
	);
};

export default Save;
