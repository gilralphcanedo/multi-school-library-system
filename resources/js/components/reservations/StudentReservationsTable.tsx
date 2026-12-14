import {
    Button,
    Chip,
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
    Typography,
} from '@mui/material';
import type { SelectChangeEvent } from '@mui/material';
import {
    STATUS_LABELS,
    STATUS_STYLES,
    formatDate,
} from '@/components/reservations/reservationStatus';
import type {
    PaginatedList,
    ReservationStatus,
    StudentReservation,
} from '@/types/reservation';

type StudentReservationsTableProps = {
    reservations: PaginatedList<StudentReservation>;
    statusFilter: string;
    onStatusFilterChange: (status: string) => void;
    onCancel: (reservationId: number) => void;
    onPageChange: (nextPage: number) => void;
    onRowsPerPageChange: (rowsPerPage: number) => void;
};

const StudentReservationsTable = ({
    reservations,
    statusFilter,
    onStatusFilterChange,
    onCancel,
    onPageChange,
    onRowsPerPageChange,
}: StudentReservationsTableProps) => (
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
            <Stack direction="row" spacing={1.5} sx={{ alignItems: 'center' }}>
                <Typography variant="subtitle1" sx={{ fontWeight: 600 }}>
                    My Reservations
                </Typography>
                <Chip
                    label={`${reservations.total} total`}
                    size="small"
                    sx={{ fontWeight: 500 }}
                />
            </Stack>

            <Select
                size="small"
                displayEmpty
                value={statusFilter}
                onChange={(event: SelectChangeEvent) =>
                    onStatusFilterChange(event.target.value)
                }
                sx={{ minWidth: { sm: 180 } }}
                inputProps={{ 'aria-label': 'Filter reservations by status' }}
            >
                <MenuItem value="">All statuses</MenuItem>
                {(Object.keys(STATUS_LABELS) as ReservationStatus[]).map(
                    (statusKey) => (
                        <MenuItem key={statusKey} value={statusKey}>
                            {STATUS_LABELS[statusKey]}
                        </MenuItem>
                    ),
                )}
            </Select>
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
                        <TableCell>Book</TableCell>
                        <TableCell width={160}>Status</TableCell>
                        <TableCell width={200}>Requested</TableCell>
                        <TableCell width={180}>Copy / Pickup</TableCell>
                        <TableCell width={120} align="right">
                            Action
                        </TableCell>
                    </TableRow>
                </TableHead>

                <TableBody>
                    {reservations.data.length === 0 ? (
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
                                    No reservations yet
                                </Typography>
                                <Typography
                                    variant="caption"
                                    color="text.secondary"
                                >
                                    {statusFilter
                                        ? 'Try selecting a different status filter.'
                                        : 'Reserve a book from your school catalog below.'}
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
                                            {reservation.book_title}
                                        </Typography>
                                        {reservation.book_author && (
                                            <Typography
                                                variant="caption"
                                                color="text.secondary"
                                            >
                                                {reservation.book_author}
                                            </Typography>
                                        )}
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
                                        {reservation.is_cancellable ? (
                                            <Button
                                                size="small"
                                                variant="outlined"
                                                color="inherit"
                                                onClick={() =>
                                                    onCancel(reservation.id)
                                                }
                                                sx={(theme) => ({
                                                    textTransform: 'none',
                                                    borderColor:
                                                        theme.palette.divider,
                                                })}
                                            >
                                                Cancel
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

export default StudentReservationsTable;
