// Import necessary dependencies
import { __ } from "@wordpress/i18n";
import { useSelect } from "@wordpress/data";
import { useState, useEffect, useMemo } from "@wordpress/element";
import {
	InspectorControls,
	useBlockProps,
} from "@wordpress/block-editor";
import {
	PanelBody,
	TextControl,
	Button,
	Spinner,
	Notice,
} from "@wordpress/components";
import "./editor.scss";

const Edit = ({ attributes, setAttributes }) => {
	const {
		selectedPostId,
		selectedPostTitle,
		selectedPostPermalink,
	} = attributes;
	const blockProps = useBlockProps({
		className: "dmg-read-more-block",
	});
	const [searchTerm, setSearchTerm] = useState("");
	const [searchId, setSearchId] = useState("");
	const [page, setPage] = useState(1);
	const perPage = 5;

	const queryArgs = useMemo(() => {
		const args = {
			per_page: perPage,
			page,
			order: "desc",
			orderby: "date",
		};

		const trimmedId = searchId.trim();
		if (trimmedId) {
			const parsedId = parseInt(trimmedId, 10);
			if (!Number.isNaN(parsedId) && String(parsedId) === trimmedId) {
				args.include = [parsedId];
				args.page = 1;
			}
		} else if (searchTerm.trim()) {
			args.search = searchTerm.trim();
		}

		return args;
	}, [perPage, page, searchId, searchTerm]);

	const { posts, isLoading } = useSelect(
		(select) => {
			const coreStore = select("core");
			const dataStore = select("core/data");
			const records = coreStore.getEntityRecords(
				"postType",
				"post",
				queryArgs,
			);
			const resolving = dataStore.isResolving("core", "getEntityRecords", [
				"postType",
				"post",
				queryArgs,
			]);

			return {
				posts: records,
				isLoading: resolving,
			};
		},
		[queryArgs],
	);

	const selectedPost = useSelect(
		(select) => {
			if (selectedPostId) {
				return select("core").getEntityRecord(
					"postType",
					"post",
					selectedPostId,
				);
			}

			return null;
		},
		[selectedPostId],
	);

	const handleSelectPost = (post) => {
		setAttributes({
			selectedPostId: post.id,
			selectedPostTitle: post.title?.rendered || "",
			selectedPostPermalink: post.link || "",
		});
	};

	const clearSelection = () => {
		setAttributes({
			selectedPostId: undefined,
			selectedPostTitle: "",
			selectedPostPermalink: "",
		});
	};

	useEffect(() => {
		if (selectedPost) {
			const title = selectedPost.title?.rendered || "";
			const link = selectedPost.link || "";

			if (
				title !== selectedPostTitle ||
				link !== selectedPostPermalink
			) {
				setAttributes({
					selectedPostTitle: title,
					selectedPostPermalink: link,
				});
			}
		}
	}, [
		selectedPost,
		selectedPostTitle,
		selectedPostPermalink,
		setAttributes,
	]);

	const renderedTitle =
		selectedPost?.title?.rendered || selectedPostTitle || "";
	const renderedLink =
		selectedPost?.link || selectedPostPermalink || "";

	const hasResults =
		Array.isArray(posts) && posts.length > 0;

	return (
		<div {...blockProps}>
			<InspectorControls>
				<PanelBody title={__("Post Selection", "dmg-read-more")}>
					<TextControl
						label={__("Search Posts", "dmg-read-more")}
						value={searchTerm}
						onChange={(value) => {
							setSearchTerm(value);
							setPage(1);
						}}
						help={__(
							"Search by title or keyword.",
							"dmg-read-more",
						)}
					/>

					<TextControl
						label={__("Search by Post ID", "dmg-read-more")}
						value={searchId}
						onChange={(value) => {
							setSearchId(value);
							setPage(1);
						}}
						help={__(
							"Enter an exact post ID to jump directly to that post.",
							"dmg-read-more",
						)}
					/>

					{isLoading && <Spinner />}

					{!isLoading && !hasResults && (
						<Notice status="info" isDismissible={false}>
							{__("No posts found.", "dmg-read-more")}
						</Notice>
					)}

					{!isLoading &&
						hasResults &&
						posts.map((post) => (
							<Button
								key={post.id}
								className="dmg-read-more-block__result"
								onClick={() => handleSelectPost(post)}
								variant={
									post.id === selectedPostId
										? "primary"
										: "secondary"
								}
							>
								{post.title?.rendered || post.slug}
							</Button>
						))}

					<div className="dmg-read-more-block__pagination">
						<Button
							onClick={() => setPage((current) => Math.max(1, current - 1))}
							disabled={page === 1}
							variant="secondary"
						>
							{__("<", "dmg-read-more")}
						</Button>
						<Button
							onClick={() => setPage((current) => current + 1)}
							variant="secondary"
							disabled={Boolean(queryArgs.include)}
						>
							{__(">", "dmg-read-more")}
						</Button>
					</div>

					<Button
						onClick={clearSelection}
						variant="link"
						disabled={!selectedPostId}
					>
						{__("Clear selection", "dmg-read-more")}
					</Button>
				</PanelBody>
			</InspectorControls>

			<p className="dmg-read-more">
				{renderedTitle && renderedLink ? (
					<>
						{__("Read More", "dmg-read-more")}
						{": "}
						<a href={renderedLink}>{renderedTitle}</a>
					</>
				) : (
					<span className="dmg-read-more-block__placeholder">
						{__("Select a post to display the Read More link.", "dmg-read-more")}
					</span>
				)}
			</p>
		</div>
	);
};

export default Edit;
