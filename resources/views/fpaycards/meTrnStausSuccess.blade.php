<style>
    body {
        font-family: Verdana, sans-serif;
        font-size: :12px;
    }

    .wrapper {
        width: 980px;
        margin: 0 auto;
    }

    table {}

    tr {
        padding: 5px
    }

    td {
        padding: 5px;
    }

    input {
        padding: 5px;
    }
</style>
<table>
    <center>
        <H3> Transaction Status </H3>
    </center>
    <table>
        <tr>
            <td><label for="txnRefNo">Transaction Ref No. :</label></td>
            <td>{{ $resMsgDTO->getPgMeTrnRefNo()}}</td>

            <td><label for="orderId">Order No. :</label></td>
            <td>{{ $resMsgDTO->getOrderId()}}</td>

            <td><label for="amount">Amount :</label></td>
            <td>{{ $resMsgDTO->getTrnAmt()}}</td>
        </tr>
        <tr>
            <td><label for="statusCode">Status Code :</label></td>
            <td>{{ $resMsgDTO->getStatusCode()}}</td>

            <td><label for="statusDesc">Status Desc :</label></td>
            <td>{{ $resMsgDTO->getStatusDesc()}}</td>

            <td><label for="txnReqDate">Transaction Request Date :</label></td>
            <td>{{ $resMsgDTO->getTrnReqDate()}}</td>
        </tr>
        <tr>
            <td><label for="responseCode">Response Code :</label></td>
            <td>{{ $resMsgDTO->getResponseCode()}}</td>

            <td><label for="statusDesc">RRN :</label></td>
            <td>{{ $resMsgDTO->getRrn()}}</td>

            <td><label for="authZStatus">AuthZCode :</label></td>
            <td>{{ $resMsgDTO->getAuthZCode()}}</td>
        </tr>
        <tr>
            <td><label for="addField1">Add Field 1 :</label></td>
            <td>{{ $resMsgDTO->getAddField1()}}</td>

            <td><label for="addField2">Add Field 2 :</label></td>
            <td>{{ $resMsgDTO->getAddField2()}}</td>

            <td><label for="addField3">Add Field 3 :</label></td>
            <td>{{ $resMsgDTO->getAddField3()}}</td>
        </tr>
        <tr>
            <td><label for="addField4">Add Field 4 :</label></td>
            <td>{{ $resMsgDTO->getAddField4()}}</td>

            <td><label for="addField5">Add Field 5 :</label></td>
            <td>{{ $resMsgDTO->getAddField5()}}</td>

            <td><label for="addField6">Add Field 6 :</label></td>
            <td>{{ $resMsgDTO->getAddField6()}}</td>
        </tr>
        <tr>
            <td><label for="addField7">Add Field 7 :</label></td>
            <td>{{ $resMsgDTO->getAddField7()}}</td>

            <td><label for="addField8">Add Field 8 :</label></td>
            <td>{{ $resMsgDTO->getAddField8()}}</td>
        </tr>

    </table>
</table>