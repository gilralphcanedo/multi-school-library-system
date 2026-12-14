import SearchIcon from '@mui/icons-material/Search';
import {
    Box,
    Button,
    Chip,
    InputAdornment,
    Paper,
    Stack,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TablePagination,
    TableRow,
    TextField,
    Typography,
} from '@mui/material';
import type { FormEvent } from 'react';
import type { BookCatalogItem, PaginatedList } from '@/types/reservation';

type BookCatalogTableProps = {
    books: PaginatedList<BookCatalogItem>;
    search: string;
    onSearch: (term: string) => void;
    onReserve: (bookId: number) => void;
    onPageChange: (nextPage: number) => void;
    onRowsPerPageChange: (rowsPerPage: number) => void;
};

const BookCatalogTable = ({
    books,
    search,
    onSearch,
    onReserve,
    onPageChange,
    onRowsPerPageChange,
}: BookCatalogTableProps) => {
    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const formData = new FormData(event.currentTarget);
        const value = formData.get('search');
        onSearch(typeof value === 'string' ? value.trim() : '');
    };

    return (
        <Paper
            elevation={0}
            sx={(theme) => ({
                border: `1px solid ${theme.palette.divider}`,
                borderRadius: 3,
                overflow: 'hidden',
                bgcolor: 'background.paper',
            })}
        >
            <Stack
                direction={{ xs: 'column', sm: 'row' }}
                spacing={2}
                sx={(theme) => ({
                    px: 3,
                    py: 2,
                    borderBottom: `1px solid ${theme.palette.divider}`,
                    alignItems: { xs: 'stretch', sm: 'center' },
                    justifyContent: 'space-between',
                })}
            >
                <Stack
                    direction="row"
                    spacing={1.5}
                    sx={{ alignItems: 'center' }}
                >
                    <Typography variant="subtitle1" sx={{ fontWeight: 600 }}>
                        School Book Catalog
                    </Typography>
                    <Chip
                        label={`${books.total} books`}
                        size="small"
                        sx={{ fontWeight: 500 }}
                    />
                </Stack>

                <Box
                    component="form"
                    onSubmit={handleSearchSubmit}
                    sx={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 1,
                    }}
                >
                    <TextField
                        key={search}
                        name="search"
                        size="small"
                        defaultValue={search}
                        placeholder="Search title, author, ISBN..."
                        sx={{ minWidth: { sm: 260 } }}
                        slotProps={{
                            input: {
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <SearchIcon
                                            fontSize="small"
                                            color="action"
                                        />
                                    </InputAdornment>
                                ),
                            },
                        }}
                    />
                    <Button
                        type="submit"
                        size="small"
                        variant="outlined"
                        color="inherit"
                        sx={(theme) => ({
                            textTransform: 'none',
                            borderColor: theme.palette.divider,
                            py: 0.9,
                        })}
                    >
                        Search
                    </Button>
                    {search && (
                        <Button
                            type="button"
                            size="small"
                            color="inherit"
                            onClick={() => onSearch('')}
                            sx={{ textTransform: 'none', py: 0.9 }}
                        >
                            Clear
                        </Button>
                    )}
                </Box>
            </Stack>

            <TableContainer>
                <Table sx={{ minWidth: 640 }}>
                    <TableHead>
                        <TableRow
                            sx={(theme) => ({
                                bgcolor:
                                    theme.palette.mode === 'dark'
                                        ? '#18181b'
                                        : '#fafafa',
                                '& .MuiTableCell-head': {
                                    fontWeight: 600,
                                    fontSize: '0.75rem',
                                    textTransform: 'uppercase',
                                    letterSpacing: '0.05em',
                                    color: 'text.secondary',
                                    py: 1.5,
                                },
                            })}
                        >
                            <TableCell>Title</TableCell>
                            <TableCell width={200}>Author</TableCell>
                            <TableCell width={160}>ISBN</TableCell>
                            <TableCell width={170}>Availability</TableCell>
                            <TableCell width={130} align="right">
                                Action
                            </TableCell>
                        </TableRow>
                    </TableHead>

                    <TableBody>
                        {books.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={5}
                                    align="center"
                                    sx={{ py: 6 }}
                                >
                                    <Typography
                                        variant="body2"
                                        color="text.primary"
                                        sx={{ fontWeight: 500 }}
                                    >
                                        No books found
                                    </Typography>
                                    <Typography
                                        variant="caption"
                                        color="text.secondary"
                                    >
                                        {search
                                            ? 'Try adjusting your search query.'
                                            : 'Your school catalog does not have any books yet.'}
                                    </Typography>
                                </TableCell>
                            </TableRow>
                        ) : (
                            books.data.map((book) => (
                                <TableRow
                                    key={book.id}
                                    hover
                                    sx={{
                                        '&:last-child td': { borderBottom: 0 },
                                        transition:
                                            'background-color 150ms ease',
                                    }}
                                >
                                    <TableCell>
                                        <Typography
                                            variant="body2"
                                            sx={{ fontWeight: 500 }}
                                        >
                                            {book.title}
                                        </Typography>
                                    </TableCell>

                                    <TableCell>
                                        <Typography
                                            variant="body2"
                                            color="text.secondary"
                                        >
                                            {book.author ?? '—'}
                                        </Typography>
                                    </TableCell>

                                    <TableCell>
                                        <Typography
                                            variant="body2"
                                            color="text.secondary"
                                            sx={{
                                                fontVariantNumeric:
                                                    'tabular-nums',
                                            }}
                                        >
                                            {book.isbn ?? '—'}
                                        </Typography>
                                    </TableCell>

                                    <TableCell>
                                        <Typography
                                            variant="body2"
                                            color="text.secondary"
                                            sx={{
                                                fontVariantNumeric:
                                                    'tabular-nums',
                                            }}
                                        >
                                            {book.reservable_copies_count === 0
                                                ? 'No copies'
                                                : `${book.available_copies_count} / ${book.copies_count} available`}
                                        </Typography>
                                    </TableCell>

                                    <TableCell align="right">
                                        {book.has_active_reservation ? (
                                            <Chip
                                                size="small"
                                                label="Reserved"
                                                sx={{ fontWeight: 500 }}
                                            />
                                        ) : (
                                            <Button
                                                size="small"
                                                variant="contained"
                                                disableElevation
                                                disabled={
                                                    book.reservable_copies_count ===
                                                    0
                                                }
                                                onClick={() =>
                                                    onReserve(book.id)
                                                }
                                                sx={{ textTransform: 'none' }}
                                            >
                                                {book.available_copies_count > 0
                                                    ? 'Reserve'
                                                    : 'Join Queue'}
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </TableContainer>

            <TablePagination
                component="div"
                count={books.total}
                page={Math.max(books.current_page - 1, 0)}
                onPageChange={(_, nextPage) => onPageChange(nextPage + 1)}
                rowsPerPage={books.per_page}
                onRowsPerPageChange={(event) =>
                    onRowsPerPageChange(parseInt(event.target.value, 10))
                }
                rowsPerPageOptions={[5, 10, 15, 25]}
                sx={(theme) => ({
                    borderTop: `1px solid ${theme.palette.divider}`,
                })}
            />
        </Paper>
    );
};

export default BookCatalogTable;
