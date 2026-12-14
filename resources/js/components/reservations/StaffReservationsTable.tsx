import SearchIcon from '@mui/icons-material/Search';
import {
    Box,
    Button,
    Chip,
    InputAdornment,
    MenuItem,
    Paper,
    Select,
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
import type { SelectChangeEvent } from '@mui/material';
import type { FormEvent } from 'react';
import {
    STATUS_LABELS,
    STATUS_STYLES,
    formatDate,
} from '@/components/reservations/reservationStatus';
import type {
    PaginatedList,
    ReservationStatus,
    StaffReservation,
} from '@/types/reservation';

export type StaffReservationAction =
    | 'approve'
    | 'allocate'
    | 'reject'
    | 'fulfill'
    | 'expire'
    | 'return-copy';

type StaffReservationsTableProps = {
    reservations: PaginatedList<StaffReservation>;
    search: string;
    statusFilter: string;
    onSearch: (term: string) => void;
    onStatusFilterChange: (status: string) => void;
    onAction: (reservationId: number, action: StaffReservationAction) => void;
    onPageChange: (nextPage: number) => void;
    onRowsPerPageChange: (rowsPerPage: number) => void;
};

const StaffReservationsTable = ({
    reservations,
    search,
    statusFilter,
    onSearch,
    onStatusFilterChange,
    onAction,
    onPageChange,
    onRowsPerPageChange,
}: StaffReservationsTableProps) => {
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
                direction={{ xs: 'column', md: 'row' }}
                spacing={2}
                sx={(theme) => ({
                    px: 3,
                    py: 2,
                    borderBottom: `1px solid ${theme.palette.divider}`,
                    alignItems: { xs: 'stretch', md: 'center' },
                    justifyContent: 'space-between',
                })}
            >
                <Stack
                    direction="row"
                    spacing={1.5}
                    sx={{ alignItems: 'center' }}
                >
                    <Typography variant="subtitle1" sx={{ fontWeight: 600 }}>
                        School Reservations
                    </Typography>
                    <Chip
                        label={`${reservations.total} total`}
                        size="small"
                        sx={{ fontWeight: 500 }}
                    />
                </Stack>

                <Stack
                    direction={{ xs: 'column', sm: 'row' }}
                    spacing={1.5}
                    sx={{ alignItems: { xs: 'stretch', sm: 'center' } }}
                >
                    <Box
                        component="form"
                        onSubmit={handleSearchSubmit}
                        sx={{ display: 'flex', alignItems: 'center', gap: 1 }}
                    >
                        <TextField
                            key={search}
                            name="search"
                            size="small"
                            defaultValue={search}
                            placeholder="Search student or book..."
                            sx={{ minWidth: { sm: 230 } }}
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

                    <Select
                        size="small"
                        displayEmpty
                        value={statusFilter}
                        onChange={(event: SelectChangeEvent) =>
                            onStatusFilterChange(event.target.value)
                        }
                        sx={{ minWidth: { sm: 170 } }}
                        inputProps={{
                            'aria-label': 'Filter reservations by status',
                        }}
                    >
                        <MenuItem value="">All statuses</MenuItem>
                        {(
                            Object.keys(STATUS_LABELS) as ReservationStatus[]
                        ).map((statusKey) => (
                            <MenuItem key={statusKey} value={statusKey}>
                                {STATUS_LABELS[statusKey]}
                            </MenuItem>
                        ))}
                    </Select>
                </Stack>
            </Stack>

            <TableContainer>
                <Table sx={{ minWidth: 820 }}>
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
                            <TableCell width={200}>Student</TableCell>
                            <TableCell>Book</TableCell>
                            <TableCell width={150}>Status</TableCell>
                            <TableCell width={175}>Requested</TableCell>
                            <TableCell width={175}>Copy / Pickup</TableCell>
                            <TableCell width={210} align="right">
                                Actions
                            </TableCell>
                        </TableRow>
                    </TableHead>

                    <TableBody>
                        {reservations.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={6}
                                    align="center"
                                    sx={{ py: 8 }}
                                >
                                    <Typography
                                        variant="body2"
                                        color="text.primary"
                                        sx={{ fontWeight: 500 }}
                                    >
                                        No reservations found
                                    </Typography>
                                    <Typography
                                        variant="caption"
                                        color="text.secondary"
                                    >
                                        {search || statusFilter
                                            ? 'Try adjusting your search or status filter.'
                                            : 'Student book reservations for this school will appear here.'}
                                    </Typography>
                                </TableCell>
                            </TableRow>
                        ) : (
                            reservations.data.map((reservation) => {
                                const style = STATUS_STYLES[reservation.status];

                                return (
                                    <TableRow
                                        key={reservation.id}
                                        hover
                                        sx={{
                                            '&:last-child td': {
                                                borderBottom: 0,
                                            },
                                            transition:
                                                'background-color 150ms ease',
                                        }}
                                    >
                                        <TableCell>
                                            <Typography
                                                variant="body2"
                                                sx={{ fontWeight: 500 }}
                                            >
                                                {reservation.student_name}
                                            </Typography>
                                            <Typography
                                                variant="caption"
                                                color="text.secondary"
                                            >
                                                {reservation.student_email}
                                            </Typography>
                                        </TableCell>

                                        <TableCell>
                                            <Typography
                                                variant="body2"
                                                sx={{ fontWeight: 500 }}
                                            >
                                                {reservation.book_title}
                                            </Typography>
                                            <Typography
                                                variant="caption"
                                                color="text.secondary"
                                            >
                                                {reservation.book_author
                                                    ? `${reservation.book_author} · `
                                                    : ''}
                                                {
                                                    reservation.available_copies_count
                                                }{' '}
                                                available
                                            </Typography>
                                        </TableCell>

                                        <TableCell>
                                            <Chip
                                                size="small"
                                                label={
                                                    STATUS_LABELS[
                                                        reservation.status
                                                    ]
                                                }
                                                sx={(theme) => ({
                                                    fontWeight: 500,
                                                    bgcolor:
                                                        theme.palette.mode ===
                                                        'dark'
                                                            ? style.darkBg
                                                            : style.lightBg,
                                                    color:
                                                        theme.palette.mode ===
                                                        'dark'
                                                            ? style.darkColor
                                                            : style.lightColor,
                                                })}
                                            />
                                        </TableCell>

                                        <TableCell>
                                            <Typography
                                                variant="body2"
                                                color="text.secondary"
                                            >
                                                {formatDate(
                                                    reservation.requested_at,
                                                )}
                                            </Typography>
                                        </TableCell>

                                        <TableCell>
                                            {reservation.allocated_copy_accession ? (
                                                <>
                                                    <Typography
                                                        variant="body2"
                                                        sx={{
                                                            fontWeight: 500,
                                                            fontVariantNumeric:
                                                                'tabular-nums',
                                                        }}
                                                    >
                                                        {
                                                            reservation.allocated_copy_accession
                                                        }
                                                    </Typography>
                                                    {reservation.status ===
                                                        'ready_for_pickup' &&
                                                        reservation.pickup_expires_at && (
                                                            <Typography
                                                                variant="caption"
                                                                color="text.secondary"
                                                            >
                                                                Until{' '}
                                                                {formatDate(
                                                                    reservation.pickup_expires_at,
                                                                )}
                                                            </Typography>
                                                        )}
                                                    {reservation.status ===
                                                        'fulfilled' && (
                                                        <Typography
                                                            variant="caption"
                                                            color="text.secondary"
                                                        >
                                                            Borrowed
                                                        </Typography>
                                                    )}
                                                </>
                                            ) : reservation.status ===
                                              'fulfilled' ? (
                                                <Typography
                                                    variant="body2"
                                                    color="text.secondary"
                                                >
                                                    Returned
                                                </Typography>
                                            ) : (
                                                <Typography
                                                    variant="body2"
                                                    color="text.secondary"
                                                >
                                                    —
                                                </Typography>
                                            )}
                                        </TableCell>

                                        <TableCell align="right">
                                            {reservation.status ===
                                            'pending' ? (
                                                <Stack
                                                    direction="row"
                                                    spacing={1}
                                                    sx={{
                                                        justifyContent:
                                                            'flex-end',
                                                    }}
                                                >
                                                    <Button
                                                        size="small"
                                                        variant="contained"
                                                        disableElevation
                                                        onClick={() =>
                                                            onAction(
                                                                reservation.id,
                                                                'approve',
                                                            )
                                                        }
                                                        sx={{
                                                            textTransform:
                                                                'none',
                                                        }}
                                                    >
                                                        Approve
                                                    </Button>
                                                    <Button
                                                        size="small"
                                                        variant="outlined"
                                                        color="inherit"
                                                        onClick={() =>
                                                            onAction(
                                                                reservation.id,
                                                                'reject',
                                                            )
                                                        }
                                                        sx={(theme) => ({
                                                            textTransform:
                                                                'none',
                                                            borderColor:
                                                                theme.palette
                                                                    .divider,
                                                        })}
                                                    >
                                                        Reject
                                                    </Button>
                                                </Stack>
                                            ) : reservation.status ===
                                              'approved' ? (
                                                <Stack
                                                    direction="row"
                                                    spacing={1}
                                                    sx={{
                                                        justifyContent:
                                                            'flex-end',
                                                    }}
                                                >
                                                    <Button
                                                        size="small"
                                                        variant="contained"
                                                        disableElevation
                                                        disabled={
                                                            reservation.available_copies_count <
                                                            1
                                                        }
                                                        onClick={() =>
                                                            onAction(
                                                                reservation.id,
                                                                'allocate',
                                                            )
                                                        }
                                                        sx={{
                                                            textTransform:
                                                                'none',
                                                        }}
                                                    >
                                                        Allocate
                                                    </Button>
                                                    <Button
                                                        size="small"
                                                        variant="outlined"
                                                        color="inherit"
                                                        onClick={() =>
                                                            onAction(
                                                                reservation.id,
                                                                'reject',
                                                            )
                                                        }
                                                        sx={(theme) => ({
                                                            textTransform:
                                                                'none',
                                                            borderColor:
                                                                theme.palette
                                                                    .divider,
                                                        })}
                                                    >
                                                        Reject
                                                    </Button>
                                                </Stack>
                                            ) : reservation.status ===
                                              'ready_for_pickup' ? (
                                                <Stack
                                                    direction="row"
                                                    spacing={1}
                                                    sx={{
                                                        justifyContent:
                                                            'flex-end',
                                                    }}
                                                >
                                                    <Button
                                                        size="small"
                                                        variant="contained"
                                                        disableElevation
                                                        onClick={() =>
                                                            onAction(
                                                                reservation.id,
                                                                'fulfill',
                                                            )
                                                        }
                                                        sx={{
                                                            textTransform:
                                                                'none',
                                                        }}
                                                    >
                                                        Fulfill
                                                    </Button>
                                                    <Button
                                                        size="small"
                                                        variant="outlined"
                                                        color="inherit"
                                                        onClick={() =>
                                                            onAction(
                                                                reservation.id,
                                                                'expire',
                                                            )
                                                        }
                                                        sx={(theme) => ({
                                                            textTransform:
                                                                'none',
                                                            borderColor:
                                                                theme.palette
                                                                    .divider,
                                                        })}
                                                    >
                                                        Expire
                                                    </Button>
                                                </Stack>
                                            ) : reservation.status ===
                                                  'fulfilled' &&
                                              reservation.allocated_copy_accession ? (
                                                <Button
                                                    size="small"
                                                    variant="outlined"
                                                    color="inherit"
                                                    onClick={() =>
                                                        onAction(
                                                            reservation.id,
                                                            'return-copy',
                                                        )
                                                    }
                                                    sx={(theme) => ({
                                                        textTransform: 'none',
                                                        borderColor:
                                                            theme.palette
                                                                .divider,
                                                    })}
                                                >
                                                    Return Copy
                                                </Button>
                                            ) : (
                                                <Typography
                                                    variant="body2"
                                                    color="text.secondary"
                                                >
                                                    —
                                                </Typography>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                );
                            })
                        )}
                    </TableBody>
                </Table>
            </TableContainer>

            <TablePagination
                component="div"
                count={reservations.total}
                page={Math.max(reservations.current_page - 1, 0)}
                onPageChange={(_, nextPage) => onPageChange(nextPage + 1)}
                rowsPerPage={reservations.per_page}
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

export default StaffReservationsTable;
