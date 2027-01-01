/**
 * Dragging a file does not exist on a phone, so touch screens get their own
 * instruction. CSS decides, which keeps server and client markup identical.
 */
export default function DropzonePrompt({
    pointer,
    touch,
}: {
    pointer: string;
    touch: string;
}) {
    return (
        <>
            <span className="pointer-coarse:hidden">{pointer}</span>
            <span className="hidden pointer-coarse:inline">{touch}</span>
        </>
    );
}
